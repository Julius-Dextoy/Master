<?php

namespace App\Services;

use App\Enums\LoanStatus;
use App\Enums\PaymentMethod;
use App\Enums\RequestStatus;
use App\Models\ActivityLog;
use App\Models\Collector;
use App\Models\Loan;
use App\Models\LoanRequest;
use App\Models\PaymentSchedule;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Interest is flat: it is charged once on the loan amount and spread over the weekly payments.
 * Amounts are computed in centavos so that no rounding difference enters a balance.
 */
class LoanService
{
    public function __construct(private NotificationService $notifications) {}

    public function approve(LoanRequest $loanRequest, int $collectorId, string $startDate, User $user): Loan
    {
        return DB::transaction(function () use ($loanRequest, $collectorId, $startDate, $user): Loan {
            $loanRequest = $this->lockPending($loanRequest);

            $loan = new Loan([
                ...$loanRequest->only(['borrower_id', 'amount', 'interest_rate', 'term_weeks']),
                'collector_id' => $collectorId,
                'start_date' => $startDate,
            ]);
            $loan->renewal_count = $loanRequest->renewal_count;
            $this->saveWithSchedule($loan);

            $loanRequest->forceFill([
                'loan_id' => $loan->id,
                'collector_id' => $collectorId,
                'start_date' => $startDate,
                'weekly_fee' => $loan->weekly_fee,
                'status' => RequestStatus::Approved,
            ])->save();
            $this->notifications->sendSms($loan->borrower, $loan, 'approval', "Your loan {$loan->number()} of PHP ".number_format((float) $loan->amount, 2).' was approved. Weekly payment: PHP '.number_format((float) $loan->weekly_fee, 2).", first due on {$loan->due_date->format('m/d/Y')}.");
            ActivityLog::record($user, 'loan approved', "Approved loan request {$loanRequest->id} as {$loan->number()}");

            return $loan;
        });
    }

    public function reject(LoanRequest $loanRequest, string $remarks, User $user): void
    {
        DB::transaction(function () use ($loanRequest, $remarks, $user): void {
            $loanRequest = $this->lockPending($loanRequest);
            $loanRequest->forceFill(['status' => RequestStatus::Rejected, 'remarks' => $remarks])->save();
            ActivityLog::record($user, 'loan rejected', "Rejected loan request {$loanRequest->id}: {$remarks}");
        });
    }

    /**
     * @param  array{collector_id: int|string, amount: int|float|string, interest_rate: int|float|string, term_weeks: int|string, start_date: string}  $terms
     */
    public function update(Loan $loan, array $terms, User $user): void
    {
        DB::transaction(function () use ($loan, $terms, $user): void {
            $loan = Loan::lockForUpdate()->findOrFail($loan->id);
            $loan->fill($terms);

            if ($loan->isDirty(['amount', 'interest_rate', 'term_weeks', 'start_date'])) {
                if ($loan->transactions()->exists()) {
                    throw ValidationException::withMessages([
                        'amount' => 'The loan terms can no longer be changed because a payment is already recorded. Only the collector can be changed.',
                    ]);
                }

                $loan->schedules()->delete();
                $this->saveWithSchedule($loan);
            } else {
                $loan->save();
            }

            ActivityLog::record($user, 'loan updated', "Updated {$loan->number()}");
        });
    }

    /**
     * Records a payment by office staff, or by the given collector. Sending the same form twice returns the first payment.
     *
     * @param  array{amount: int|float|string, date: string, payment_method: string, submission_key: string, receipt_file?: string|null, remarks?: string|null}  $payment
     */
    public function recordPayment(int $loanId, array $payment, User $recorder, ?Collector $collector = null): Transaction
    {
        return DB::transaction(function () use ($loanId, $payment, $recorder, $collector): Transaction {
            $loan = Loan::with('borrower')->lockForUpdate()->findOrFail($loanId);
            $recorded = Transaction::where('submission_key', $payment['submission_key'])->first();

            if ($recorded !== null) {
                return $recorded;
            }

            if ($collector !== null && $loan->collector_id !== $collector->id) {
                throw ValidationException::withMessages(['loan_id' => 'This loan is not assigned to you.']);
            }

            $paid = $this->toCentavos($payment['amount']);
            $balance = $this->toCentavos($loan->balance);

            if ($loan->isArchived() || $paid > $balance) {
                throw ValidationException::withMessages([
                    'amount' => $loan->isArchived() || $balance === 0
                        ? 'This loan can no longer accept payments.'
                        : 'The payment is higher than the remaining balance of ₱'.number_format($balance / 100, 2).'.',
                ]);
            }

            $transaction = new Transaction([...$payment, 'loan_id' => $loan->id]);
            $transaction->forceFill([
                'user_id' => $loan->borrower->user_id,
                'received_by' => $collector === null ? $recorder->id : null,
                'collector_id' => $collector?->id,
                'reference_no' => (string) Str::uuid(),
                'status' => 'posted',
            ])->save();
            $transaction->forceFill([
                'reference_no' => sprintf('OR-%s-%06d', $transaction->date->year, $transaction->id),
            ])->save();

            $this->applyToSchedule($loan, $paid);
            $loan->balance = $this->toPesos($balance - $paid);
            $this->refreshStatus($loan);

            if (Setting::isOn('notify_payment')) {
                $message = 'We received your payment of '.number_format($paid / 100, 2)." for {$loan->number()} on {$transaction->date->format('m/d/Y')}.";
                $this->notifications->send($loan->borrower->user_id, $loan, 'payment', "{$message} Thank you!");
                $this->notifications->sendSms($loan->borrower, $loan, 'payment', "{$message} Ref: {$transaction->reference_no}. Balance: ".number_format((float) $loan->balance, 2).'.');
            }

            ActivityLog::record($recorder, 'payment recorded', "{$transaction->reference_no}: ₱{$transaction->amount} for {$loan->number()}, ".PaymentMethod::from($payment['payment_method'])->label());

            return $transaction;
        });
    }

    /**
     * Sets the next due date, the loan status, and the overdue weeks as of today (FR-053).
     * A payment stays Due until the number of days in the reminder schedule has passed.
     */
    public function refreshStatus(Loan $loan): void
    {
        $overdueBefore = Setting::overdueBefore();
        $loan->schedules()->where('status', 'Pending')
            ->where('due_date', '<', $overdueBefore->toDateString())->update(['status' => 'Overdue']);
        $loan->schedules()->where('status', 'Overdue')
            ->where('due_date', '>=', $overdueBefore->toDateString())->update(['status' => 'Pending']);

        $nextDueDate = $loan->schedules()->where('status', '!=', 'Paid')->orderBy('week_no')->first()?->due_date;
        $loan->due_date = $nextDueDate;
        $loan->status = match (true) {
            $this->toCentavos($loan->balance) === 0 => LoanStatus::FullyPaid,
            $nextDueDate === null || $nextDueDate->isAfter(today()) => LoanStatus::Active,
            $nextDueDate->isBefore($overdueBefore) => LoanStatus::Overdue,
            default => LoanStatus::Due,
        };
        $loan->save();
    }

    private function lockPending(LoanRequest $loanRequest): LoanRequest
    {
        $loanRequest = LoanRequest::with('borrower')->lockForUpdate()->findOrFail($loanRequest->id);

        if ($loanRequest->status !== RequestStatus::Pending) {
            throw ValidationException::withMessages(['request' => 'This loan request has already been reviewed.']);
        }

        if ($loanRequest->borrower->isArchived()) {
            throw ValidationException::withMessages(['request' => 'Restore the borrower from the Archive before reviewing this request.']);
        }

        return $loanRequest;
    }

    private function saveWithSchedule(Loan $loan): void
    {
        $total = (int) round($this->toCentavos($loan->amount) * (100 + (float) $loan->interest_rate) / 100);
        $weekly = (int) ceil($total / $loan->term_weeks);
        $loan->weekly_fee = $this->toPesos($weekly);
        $loan->balance = $this->toPesos($total);
        $loan->save();

        $startDate = CarbonImmutable::parse($loan->start_date);
        $schedules = [];

        for ($week = 1; $week <= $loan->term_weeks; $week++) {
            $isLastWeek = $week === (int) $loan->term_weeks;
            $schedules[] = [
                'week_no' => $week,
                'due_date' => $startDate->addWeeks($week)->toDateString(),
                'amount_due' => $this->toPesos($isLastWeek ? $total - $weekly * ($week - 1) : $weekly),
            ];
        }

        $loan->schedules()->createMany($schedules);
        $this->refreshStatus($loan);
    }

    /**
     * Pays the oldest unpaid weeks first.
     */
    private function applyToSchedule(Loan $loan, int $paid): void
    {
        /** @var PaymentSchedule $schedule */
        foreach ($loan->schedules()->where('status', '!=', 'Paid')->orderBy('week_no')->get() as $schedule) {
            if ($paid === 0) {
                break;
            }

            $due = $this->toCentavos($schedule->amount_due);
            $alreadyPaid = $this->toCentavos($schedule->amount_paid);
            $applied = min($paid, $due - $alreadyPaid);
            $paid -= $applied;
            $schedule->forceFill([
                'amount_paid' => $this->toPesos($alreadyPaid + $applied),
                'status' => $alreadyPaid + $applied === $due ? 'Paid' : $schedule->status,
            ])->save();
        }
    }

    private function toCentavos(int|float|string $amount): int
    {
        return (int) round((float) $amount * 100);
    }

    private function toPesos(int $centavos): string
    {
        return number_format($centavos / 100, 2, '.', '');
    }
}
