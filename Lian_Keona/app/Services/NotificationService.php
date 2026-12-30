<?php

namespace App\Services;

use App\Enums\Module;
use App\Jobs\SendSms;
use App\Models\Borrower;
use App\Models\Loan;
use App\Models\Notification;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Creates the in-app notifications and the SMS messages. No SMS is created while the gateway is not connected.
 */
class NotificationService
{
    public function __construct(private SmsGateway $gateway) {}

    public function send(?int $userId, ?Loan $loan, string $type, string $message, ?CarbonInterface $dueDate = null): void
    {
        if ($userId === null) {
            return;
        }

        Notification::create([
            'user_id' => $userId, 'loan_id' => $loan?->id, 'type' => $type, 'channel' => 'in-app',
            'message' => Str::limit($message, 247), 'due_date' => $dueDate, 'status' => 'sent', 'sent_at' => now(),
        ]);
    }

    /**
     * The message is sent by the queue, so that nobody waits for the gateway.
     */
    public function sendSms(Borrower $borrower, ?Loan $loan, string $type, string $message, ?CarbonInterface $dueDate = null): bool
    {
        if (! $this->gateway->isConnected() || blank($borrower->contact_no)) {
            return false;
        }

        $sms = Notification::create([
            'borrower_id' => $borrower->id, 'loan_id' => $loan?->id, 'type' => $type, 'channel' => 'sms', 'contact_no' => $borrower->contact_no,
            'message' => Str::limit($message, 247), 'due_date' => $dueDate, 'status' => 'pending',
        ]);
        SendSms::dispatch($sms->id)->afterCommit();

        return true;
    }

    public function sendToStaff(Module $module, ?Loan $loan, string $type, string $message): void
    {
        foreach ($this->staffWith($module) as $userId) {
            $this->send($userId, $loan, $type, $message);
        }
    }

    /**
     * Reminds borrowers and staff once about every due date (FR-052 to FR-054),
     * following the reminder schedule and the switches in the settings.
     */
    public function remind(): int
    {
        if (! Setting::isOn('notify_due')) {
            return 0;
        }

        $days = (int) Setting::read('reminder_days');
        $overdueBefore = Setting::overdueBefore();
        $remindsBorrower = Setting::isOn('remind_borrower');
        $owners = $this->staffWith(Module::Settings);
        $staff = $this->staffWith(Module::Loans)->filter(
            fn (int $id): bool => Setting::isOn($owners->contains($id) ? 'remind_owner' : 'remind_staff'),
        );
        $count = 0;

        $loans = Loan::open()->with('borrower')->whereNotNull('due_date')
            ->where('due_date', '<', today()->addDays($days + 1)->toDateString());

        foreach ($loans->lazyById(200) as $loan) {
            $type = $loan->due_date->isBefore($overdueBefore) ? 'overdue' : 'due-date';
            $earlier = Notification::where('loan_id', $loan->id)->where('type', $type)
                ->whereDate('due_date', $loan->due_date)->get(['user_id', 'channel']);
            $isSent = $earlier->where('channel', 'in-app')->pluck('user_id')->flip();
            $amount = $this->amountDue($loan);

            if ($amount === null) {
                continue;
            }

            $verb = $loan->due_date->isBefore(today()) ? 'was' : 'is';
            $messages = $staff->mapWithKeys(fn (int $id): array => [$id => "{$loan->borrower->fullName()} ({$loan->number()}): a payment of {$amount} {$verb} due on {$loan->due_date->format('m/d/Y')}."]);

            if ($remindsBorrower && $loan->borrower->user_id !== null) {
                $messages[$loan->borrower->user_id] = $this->borrowerMessage($loan, $amount);
            }

            if ($remindsBorrower && ! $earlier->contains('channel', 'sms')
                && $this->sendSms($loan->borrower, $loan, $type, $this->borrowerMessage($loan, $amount), $loan->due_date)) {
                $count++;
            }

            foreach ($messages->diffKeys($isSent) as $userId => $message) {
                $this->send($userId, $loan, $type, $message, $loan->due_date);
                $count++;
            }
        }

        return $count;
    }

    /**
     * Sends one reminder now, chosen by office staff. Returns the channels that were used.
     *
     * @return list<string>
     */
    public function remindBorrower(Loan $loan): array
    {
        $amount = $this->amountDue($loan);

        if ($amount === null || $loan->due_date === null) {
            throw ValidationException::withMessages(['reminder' => "{$loan->number()} has no unpaid payment."]);
        }

        $type = $loan->due_date->isBefore(Setting::overdueBefore()) ? 'overdue' : 'due-date';
        $message = $this->borrowerMessage($loan, $amount);
        $this->send($loan->borrower->user_id, $loan, $type, $message, $loan->due_date);

        return array_keys(array_filter([
            'mobile app' => $loan->borrower->user_id !== null,
            'SMS' => $this->sendSms($loan->borrower, $loan, $type, $message, $loan->due_date),
        ]));
    }

    private function amountDue(Loan $loan): ?string
    {
        $schedule = $loan->schedules()->where('status', '!=', 'Paid')->orderBy('week_no')->first();

        return $schedule === null ? null : number_format($schedule->amount_due - $schedule->amount_paid, 2);
    }

    private function borrowerMessage(Loan $loan, string $amount): string
    {
        $isLate = $loan->due_date->isBefore(today());

        return "Your payment of {$amount} for {$loan->number()} ".($isLate ? 'was' : 'is')." due on {$loan->due_date->format('m/d/Y')}."
            .($isLate ? ' Please pay as soon as possible.' : '');
    }

    /**
     * @return Collection<int, int>
     */
    private function staffWith(Module $module): Collection
    {
        $roleIds = Role::all()->filter(fn (Role $role): bool => ! $role->isMobile() && in_array($module->value, $role->views, true))->modelKeys();

        return User::whereIn('role_id', $roleIds)->where('status', 'Active')->pluck('id');
    }
}
