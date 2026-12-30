<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Borrower;
use App\Models\Loan;
use App\Models\Notification;
use App\Models\PaymentConfirmation;
use App\Models\Setting;
use App\Services\NotificationService;
use App\Services\SmsGateway;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SmsController extends Controller
{
    private const PER_PAGE = 25;

    /**
     * Compares the payments that borrowers reported by SMS with the collections recorded by collectors.
     */
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(PaymentConfirmation::STATUSES)],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'loan' => ['nullable', 'integer', 'exists:tbl_loans,id'],
        ]);
        $from = CarbonImmutable::parse($filters['from'] ?? today()->startOfMonth());
        $to = CarbonImmutable::parse($filters['to'] ?? $from->endOfMonth())->startOfDay();
        $period = PaymentConfirmation::where('payment_date', '>=', $from->toDateString())
            ->where('payment_date', '<', $to->addDay()->toDateString());
        $counts = collect(PaymentConfirmation::STATUSES)
            ->mapWithKeys(fn (string $status): array => [$status => (clone $period)->havingStatus($status)->count()])->all();

        return view('sms.index', [
            'checked' => isset($filters['loan'])
                ? PaymentConfirmation::withCollected()->where('loan_id', $filters['loan'])->latest('payment_date')->first()
                : null,
            'counts' => ['All' => array_sum($counts), ...$counts],
            'from' => $from,
            'to' => $to,
            'loans' => $this->loanOptions(),
            'loanId' => $filters['loan'] ?? null,
            'matches' => $period->withCollected()->with('loan.borrower')
                ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->havingStatus($status))
                ->latest('received_at')->latest('id')->paginate(self::PER_PAGE)->withQueryString(),
            'status' => $filters['status'] ?? null,
        ]);
    }

    /**
     * Saves the amount that a borrower reported by SMS. A second report for the same day corrects the first.
     */
    public function confirm(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'loan_id' => ['required', 'integer', Rule::exists('tbl_loans', 'id')->whereNull('archived_at')],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999'],
            'received_at' => ['required', 'date_format:Y-m-d\TH:i', 'before_or_equal:now'],
        ]);
        $receivedAt = CarbonImmutable::parse($data['received_at']);
        $loan = Loan::findOrFail($data['loan_id']);

        DB::transaction(function () use ($request, $data, $receivedAt, $loan): void {
            $confirmation = PaymentConfirmation::where('loan_id', $loan->id)->whereDate('payment_date', $receivedAt)->first()
                ?? new PaymentConfirmation(['loan_id' => $loan->id, 'payment_date' => $receivedAt->startOfDay()]);
            $confirmation->fill(['amount' => $data['amount'], 'received_at' => $receivedAt, 'recorded_by' => $request->user()->id])->save();
            ActivityLog::record($request->user(), 'borrower payment sms', "Recorded ₱{$confirmation->amount} reported by SMS for {$loan->number()} on {$receivedAt->format('m/d/Y')}");
        });

        return redirect()->route('sms.index', ['loan' => $loan->id, 'from' => $receivedAt->startOfMonth()->toDateString()])
            ->with('status', "The SMS for {$loan->number()} was recorded.");
    }

    public function logs(Request $request, SmsGateway $gateway): View
    {
        $date = $request->validate(['date' => ['nullable', 'date_format:Y-m-d']])['date'] ?? null;

        return view('sms.logs', [
            'borrowers' => Borrower::active()->options(),
            'date' => $date,
            'isConnected' => $gateway->isConnected(),
            'messages' => Notification::where('channel', 'sms')->with('borrower')
                ->when($date, fn (Builder $query) => $query->where('created_at', '>=', $date)->where('created_at', '<', CarbonImmutable::parse($date)->addDay()))
                ->latest('id')->paginate(self::PER_PAGE)->withQueryString(),
        ]);
    }

    public function send(Request $request, NotificationService $notifications, SmsGateway $gateway): RedirectResponse
    {
        $data = $request->validate([
            'borrowers' => ['required', 'array', 'max:500'],
            'borrowers.*' => ['integer', 'distinct', Rule::exists('tbl_borrower', 'id')->whereNull('archived_at')],
            /* The gateway silently drops a message that starts with the word TEST. */
            'message' => ['required', 'string', 'max:247', 'not_regex:/^\s*test/i'],
        ], ['message.not_regex' => 'The message cannot start with the word TEST, because the SMS gateway ignores it.']);

        if (! $gateway->isConnected()) {
            throw ValidationException::withMessages(['message' => 'The SMS gateway is not connected yet. No message was sent.']);
        }

        $count = DB::transaction(function () use ($request, $data, $notifications): int {
            $count = Borrower::findMany($data['borrowers'])
                ->filter(fn (Borrower $borrower): bool => $notifications->sendSms($borrower, null, 'message', $data['message']))->count();
            ActivityLog::record($request->user(), 'sms sent', "Queued an SMS for {$count} borrowers");

            return $count;
        });

        return redirect()->route('sms.logs')->with('status', "The SMS for {$count} ".Str::plural('borrower', $count).' is being sent.');
    }

    public function reminders(string $tab = 'due-soon'): View
    {
        $dueSoon = $this->dueLoans()
            ->where('due_date', '>=', Setting::overdueBefore()->toDateString())
            ->where('due_date', '<', today()->addDays((int) Setting::read('reminder_days') + 1)->toDateString());
        $overdue = $this->dueLoans()->where('due_date', '<', Setting::overdueBefore()->toDateString());

        return view('sms.reminders', [
            'dueSoonCount' => (clone $dueSoon)->count(),
            'overdueCount' => (clone $overdue)->count(),
            'loans' => $tab === 'schedule' ? null : ($tab === 'overdue' ? $overdue : $dueSoon)->paginate(self::PER_PAGE),
            'settings' => Setting::values(),
            'tab' => $tab,
        ]);
    }

    public function remind(Request $request, Loan $loan, NotificationService $notifications, SmsGateway $gateway): RedirectResponse
    {
        $name = $loan->borrower->fullName();

        if ($loan->borrower->user_id === null && ! $gateway->isConnected()) {
            throw ValidationException::withMessages(['reminder' => "{$name} has no mobile app account, and the SMS gateway is not connected yet. No reminder was sent."]);
        }

        $channels = implode(' and ', $notifications->remindBorrower($loan));

        if ($channels === '') {
            throw ValidationException::withMessages(['reminder' => "{$name} has no mobile number and no mobile app account. No reminder was sent."]);
        }

        ActivityLog::record($request->user(), 'reminder sent', "Reminded {$name} about {$loan->number()} by {$channels}");

        return back()->with('status', "The reminder was sent to {$name} by {$channels}.");
    }

    /**
     * @return list<array{id: int, borrower_id: int, borrower: string, number: string}>
     */
    private function loanOptions(): array
    {
        return Loan::listed()->with('borrower')->orderBy('id')->get()
            ->map(fn (Loan $loan): array => ['id' => $loan->id, 'borrower_id' => $loan->borrower_id, 'borrower' => $loan->borrower->fullName(), 'number' => $loan->number()])->all();
    }

    /**
     * @return Builder<Loan>
     */
    private function dueLoans(): Builder
    {
        return Loan::open()->with([
            'borrower', 'collector', 'notifications' => fn ($query) => $query->whereIn('type', ['due-date', 'overdue']),
            'schedules' => fn ($query) => $query->where('status', '!=', 'Paid')->orderBy('week_no'),
        ])->orderBy('due_date')->orderBy('id');
    }
}
