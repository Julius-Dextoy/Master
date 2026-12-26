<?php

namespace App\Console\Commands;

use App\Models\Loan;
use App\Services\LoanService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('loans:refresh-status')]
#[Description('Mark loans as Due or Overdue based on their unpaid weeks')]
class RefreshLoanStatuses extends Command
{
    public function handle(LoanService $loans): int
    {
        Loan::open()->select('id')->chunkById(200, function ($chunk) use ($loans): void {
            foreach ($chunk as $loan) {
                DB::transaction(fn () => $loans->refreshStatus(Loan::lockForUpdate()->findOrFail($loan->id)));
            }
        });

        return self::SUCCESS;
    }
}
