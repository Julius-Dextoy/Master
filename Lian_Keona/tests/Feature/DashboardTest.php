<?php

namespace Tests\Feature;

use App\Enums\LoanStatus;
use App\Models\Borrower;
use App\Models\Loan;
use App\Models\PaymentSchedule;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_figures_match_the_recorded_loans_and_payments(): void
    {
        $this->withoutVite();
        $this->travelTo('2026-12-16 10:00:00');
        $borrower = Borrower::factory()->create();
        Borrower::factory()->create(['status' => 'Inactive']);
        $loan = Loan::factory()->for($borrower)->create(['balance' => 5000]);
        Loan::factory()->for($borrower)->create(['balance' => 2500.50, 'status' => LoanStatus::Overdue]);
        Loan::factory()->for($borrower)->create(['balance' => 0, 'status' => LoanStatus::FullyPaid]);
        Loan::factory()->for($borrower)->create(['archived_at' => now()]);
        PaymentSchedule::factory()->for($loan)->create(['due_date' => '2026-12-15', 'amount_due' => 1000, 'amount_paid' => 400]);
        PaymentSchedule::factory()->for($loan)->create(['week_no' => 2, 'due_date' => '2026-12-16', 'amount_due' => 1000]);
        Transaction::factory()->for($loan)->create(['date' => '2026-12-16', 'amount' => 100]);
        Transaction::factory()->for($loan)->create(['date' => '2026-12-14', 'amount' => 200]);
        Transaction::factory()->for($loan)->create(['date' => '2026-12-01', 'amount' => 400]);
        Transaction::factory()->for($loan)->create(['date' => '2026-11-30', 'amount' => 800]);
        Transaction::factory()->for($loan)->create(['date' => '2026-12-16', 'amount' => 1600, 'status' => 'voided']);

        $summary = $this->actingAs(User::factory()->create())->get('/dashboard')->assertOk()->viewData('summary');

        $this->assertEquals([
            'activeBorrowers' => 1,
            'activeLoans' => 2,
            'remainingBalances' => 7500.50,
            'outstandingPayments' => 600,
            'collectedToday' => 100,
            'collectedThisWeek' => 300,
            'collectedThisMonth' => 700,
            'pendingRemittance' => 0,
        ], $summary);
    }
}
