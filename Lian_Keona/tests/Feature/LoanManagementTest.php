<?php

namespace Tests\Feature;

use App\Enums\LoanStatus;
use App\Enums\Module;
use App\Enums\RequestStatus;
use App\Models\Borrower;
use App\Models\Collector;
use App\Models\Loan;
use App\Models\LoanRequest;
use App\Models\PaymentSchedule;
use App\Models\Role;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoanManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->travelTo('2026-12-16 10:00:00');
    }

    public function test_loan_application_waits_for_review(): void
    {
        $borrower = Borrower::factory()->create();

        $this->actingAs($this->userWith(Module::Loans))->post('/loan-requests', [
            'borrower_id' => $borrower->id, 'collector_id' => '', 'amount' => '5000', 'interest_rate' => '10', 'term_weeks' => '10', 'start_date' => '2026-12-16',
        ])->assertSessionHasNoErrors()->assertRedirect('/loans/requests');

        $this->assertDatabaseHas('tbl_loan_request', ['borrower_id' => $borrower->id, 'status' => 'Pending', 'amount' => 5000]);
        $this->assertDatabaseEmpty('tbl_loans');
        $this->get('/loans/requests')->assertSee($borrower->fullName());
    }

    public function test_approval_creates_a_schedule_that_adds_up_to_the_balance(): void
    {
        $loan = $this->approve(['amount' => 1000, 'interest_rate' => 5, 'term_weeks' => 9]);

        $this->assertSame(['1050.00', '116.67', LoanStatus::Active], [$loan->balance, $loan->weekly_fee, $loan->status]);
        $this->assertSame('2026-12-23', $loan->due_date->toDateString());
        $schedules = $loan->schedules()->orderBy('week_no')->get();
        $this->assertCount(9, $schedules);
        $this->assertSame('116.64', $schedules->last()->amount_due);
        $this->assertSame('2027-02-17', $schedules->last()->due_date->toDateString());
        $this->assertEqualsWithDelta(1050, $schedules->sum('amount_due'), 0.001);
        $this->assertSame(RequestStatus::Approved, LoanRequest::sole()->status);
    }

    public function test_a_request_is_reviewed_only_once(): void
    {
        $loan = $this->approve();

        $this->put('/loan-requests/'.LoanRequest::sole()->id, ['decision' => 'approve', 'collector_id' => $loan->collector_id, 'start_date' => '2026-12-16'])
            ->assertSessionHasErrors('request');
        $this->assertDatabaseCount('tbl_loans', 1);
    }

    public function test_declining_a_request_requires_remarks(): void
    {
        $loanRequest = LoanRequest::factory()->create();
        $this->actingAs($this->userWith(Module::Loans));

        $this->put("/loan-requests/{$loanRequest->id}", ['decision' => 'reject'])->assertSessionHasErrors('remarks');
        $this->put("/loan-requests/{$loanRequest->id}", ['decision' => 'reject', 'remarks' => 'Incomplete documents'])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('tbl_loan_request', ['id' => $loanRequest->id, 'status' => 'Rejected', 'remarks' => 'Incomplete documents']);
        $this->assertDatabaseEmpty('tbl_loans');
    }

    public function test_terms_can_change_only_before_the_first_payment(): void
    {
        $loan = $this->approve();
        $collector = Collector::factory()->create();
        $terms = ['collector_id' => $loan->collector_id, 'amount' => 2000, 'interest_rate' => 10, 'term_weeks' => 4, 'start_date' => '2026-12-16'];

        $this->put("/loans/{$loan->id}", $terms)->assertSessionHasNoErrors();
        $this->assertSame('2200.00', $loan->refresh()->balance);
        $this->assertSame(4, $loan->schedules()->count());

        Transaction::factory()->for($loan)->create();
        $this->put("/loans/{$loan->id}", ['amount' => 3000] + $terms)->assertSessionHasErrors('amount');
        $this->assertSame('2000.00', $loan->refresh()->amount);
        $this->put("/loans/{$loan->id}", ['collector_id' => $collector->id] + $terms)->assertSessionHasNoErrors();
        $this->assertSame($collector->id, $loan->refresh()->collector_id);
    }

    public function test_only_a_fully_paid_loan_can_be_renewed_and_only_once(): void
    {
        $this->actingAs($this->userWith(Module::Loans));
        $open = Loan::factory()->create();
        $paid = Loan::factory()->create(['status' => LoanStatus::FullyPaid, 'balance' => 0]);

        $this->post("/loans/{$open->id}/reloan")->assertSessionHasErrors('loan');
        $this->post("/loans/{$paid->id}/reloan")->assertSessionHasNoErrors();
        $this->post("/loans/{$paid->id}/reloan")->assertSessionHasErrors('loan');

        $this->assertSame([$paid->id, 1], [LoanRequest::sole()->loan_id, LoanRequest::sole()->renewal_count]);
    }

    public function test_portfolio_shows_the_open_loans_of_each_collector(): void
    {
        $collector = Collector::factory()->create();
        $borrower = Borrower::factory()->create();
        $loan = Loan::factory()->for($collector)->for($borrower)->create(['amount' => 5000]);
        Loan::factory()->for($collector)->for($borrower)->create(['amount' => 1000]);
        Loan::factory()->for($collector)->create(['amount' => 900, 'status' => LoanStatus::FullyPaid]);
        Transaction::factory()->for($loan)->create(['collector_id' => $collector->id, 'amount' => 500]);
        Transaction::factory()->for($loan)->create(['collector_id' => $collector->id, 'amount' => 700, 'status' => 'voided']);

        $row = $this->actingAs($this->userWith(Module::Loans))->get('/loans')->assertOk()->viewData('collectors')->sole();

        $this->assertEquals([6000, 1, 500], [$row->total_amount, $row->borrowers_count, $row->collected_amount]);
    }

    public function test_daily_check_marks_due_and_overdue_loans(): void
    {
        [$due, $overdue, $active] = Loan::factory()->count(3)->create();
        PaymentSchedule::factory()->for($due)->create(['due_date' => '2026-12-16']);
        PaymentSchedule::factory()->for($overdue)->create(['due_date' => '2026-12-15']);
        PaymentSchedule::factory()->for($active)->create(['due_date' => '2026-12-17']);

        $this->artisan('loans:refresh-status')->assertSuccessful();

        $this->assertSame(LoanStatus::Due, $due->refresh()->status);
        $this->assertSame(LoanStatus::Overdue, $overdue->refresh()->status);
        $this->assertSame('Overdue', $overdue->schedules()->sole()->status);
        $this->assertSame(LoanStatus::Active, $active->refresh()->status);
    }

    /**
     * @param  array<string, int>  $terms
     */
    private function approve(array $terms = []): Loan
    {
        $loanRequest = LoanRequest::factory()->create($terms);
        $this->actingAs($this->userWith(Module::Loans))->put("/loan-requests/{$loanRequest->id}", [
            'decision' => 'approve', 'collector_id' => Collector::factory()->create()->id, 'start_date' => '2026-12-16',
        ])->assertSessionHasNoErrors();

        return Loan::sole();
    }

    private function userWith(Module ...$modules): User
    {
        return User::factory()->for(Role::factory()->create(['views' => array_column($modules, 'value')]))->create();
    }
}
