<?php

namespace App\Console\Commands;

use App\Services\BackupService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

#[Signature('db:backup')]
#[Description('Save the daily backup of the database and delete the oldest daily backups')]
class BackupDatabase extends Command
{
    public function handle(BackupService $backups): int
    {
        try {
            $name = $backups->create('daily');
        } catch (ValidationException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $backups->deleteOldDailyBackups();
        $this->info("{$name} was created.");

        return self::SUCCESS;
    }
}
