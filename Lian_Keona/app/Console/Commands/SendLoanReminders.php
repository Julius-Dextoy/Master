<?php

namespace App\Console\Commands;

use App\Services\NotificationService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('loans:send-reminders')]
#[Description('Notify borrowers and staff about payments that are due soon or overdue')]
class SendLoanReminders extends Command
{
    public function handle(NotificationService $notifications): int
    {
        $this->info("{$notifications->remind()} notifications were created.");

        return self::SUCCESS;
    }
}
