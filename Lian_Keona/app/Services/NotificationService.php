<?php

namespace App\Services;

use App\Enums\Module;
use App\Models\Loan;
use App\Models\Notification;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Creates the in-app notifications. SMS delivery is added when the gateway is connected.
 */
class NotificationService
{
    private const DEFAULT_REMINDER_DAYS = 3;

    public function send(?int $userId, Loan $loan, string $type, string $message, ?CarbonInterface $dueDate = null): void
    {
        if ($userId === null) {
            return;
        }

        Notification::create([
            'user_id' => $userId, 'loan_id' => $loan->id, 'type' => $type, 'channel' => 'in-app',
            'message' => Str::limit($message, 247), 'due_date' => $dueDate, 'status' => 'sent', 'sent_at' => now(),
        ]);
    }

    public function sendToStaff(Module $module, Loan $loan, string $type, string $message): void
    {
        foreach ($this->staffWith($module) as $userId) {
            $this->send($userId, $loan, $type, $message);
        }
    }

    /**
     * Reminds borrowers and staff once about every due date (FR-052 to FR-054).
     */
    public function remind(): int
    {
        $days = (int) (Setting::where('name', 'reminder_days')->value('value') ?? self::DEFAULT_REMINDER_DAYS);
        $staff = $this->staffWith(Module::Loans);
        $count = 0;

        $loans = Loan::open()->with('borrower')->whereNotNull('due_date')
            ->where('due_date', '<', today()->addDays($days + 1)->toDateString());

        foreach ($loans->lazyById(200) as $loan) {
            $isOverdue = $loan->due_date->isBefore(today());
            $type = $isOverdue ? 'overdue' : 'due-date';
            $isSent = Notification::where('loan_id', $loan->id)->where('type', $type)
                ->whereDate('due_date', $loan->due_date)->pluck('user_id')->flip();
            $schedule = $loan->schedules()->where('status', '!=', 'Paid')->orderBy('week_no')->first();

            if ($schedule === null) {
                continue;
            }

            $amount = number_format($schedule->amount_due - $schedule->amount_paid, 2);
            $date = $loan->due_date->format('m/d/Y');
            $verb = $isOverdue ? 'was' : 'is';
            $messages = $staff->mapWithKeys(fn (int $id): array => [$id => "{$loan->borrower->fullName()} ({$loan->number()}): a payment of {$amount} {$verb} due on {$date}."]);

            if ($loan->borrower->user_id !== null) {
                $messages[$loan->borrower->user_id] = "Your payment of {$amount} for {$loan->number()} {$verb} due on {$date}.".($isOverdue ? ' Please pay as soon as possible.' : '');
            }

            foreach ($messages->diffKeys($isSent) as $userId => $message) {
                $this->send($userId, $loan, $type, $message, $loan->due_date);
                $count++;
            }
        }

        return $count;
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
