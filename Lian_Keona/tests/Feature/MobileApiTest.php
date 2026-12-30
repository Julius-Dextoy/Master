<?php

namespace Tests\Feature;

use App\Enums\LoanStatus;
use App\Enums\Module;
use App\Models\Borrower;
use App\Models\Collector;
use App\Models\ConcernReport;
use App\Models\Loan;
use App\Models\LoanRequest;
use App\Models\Notification;
use App\Models\PaymentSchedule;
use App\Models\Role;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class MobileApiTest extends TestCase
{
    use RefreshDatabase;

    private Collector $collector;

    private Borrower $borrower;

    private Loan $loan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-16 10:00:00');
        $this->collector = Collector::factory()->create();
        $this->borrower = Borrower::factory()->create(['firstname' => 'Lito', 'lastname' => 'Navarro']);
        $collectorRole = Role::factory()->create(['views' => ['home', 'borrowers', 'loans', 'transactions', 'concerns']]);
        $borrowerRole = Role::factory()->create(['views' => ['home', 'loans', 'transactions']]);
        $this->collector->user()->associate(User::factory()->for($collectorRole)->create())->save();
        $this->borrower->user()->associate(User::factory()->for($borrowerRole)->create())->save();
        $this->loan = $this->loanFor($this->borrower, $this->collector);
    }

    public function test_collector_sees_only_assigned_open_loans(): void
    {
        $this->loanFor(Borrower::factory()->create(), Collector::factory()->create());
        Loan::factory()->for($this->borrower)->for($this->collector)->create(['balance' => 0, 'status' => LoanStatus::FullyPaid]);

        $this->as($this->collector)->getJson('/api/collector/loans')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.borrower', $this->borrower->fullName())
            ->assertJsonPath('data.0.weeklyFee', '100.00')->assertJsonPath('data.0.isPaidThisWeek', false);
    }

    public function test_collector_payment_updates_the_loan_once_and_notifies_the_borrower(): void
    {
        $payment = ['loan_id' => $this->loan->id, 'amount' => '100', 'submission_key' => (string) Str::uuid()];

        $this->as($this->collector)->postJson('/api/collector/payments', $payment)->assertCreated()->assertJsonPath('balance', '200.00');
        $this->postJson('/api/collector/payments', $payment)->assertOk();

        $transaction = Transaction::sole();
        $this->assertSame([$this->collector->id, null, 'collector'], [$transaction->collector_id, $transaction->received_by, $transaction->payment_method->value]);
        $this->getJson('/api/collector/loans')->assertJsonPath('data.0.isPaidThisWeek', true);
        $this->getJson('/api/home')->assertJsonPath('collected', '100.00')->assertJsonPath('quota', '100.00');
        $this->as($this->borrower)->getJson('/api/home')->assertJsonPath('unreadNotifications', 1)->assertJsonPath('payments.0.by', $this->collector->fullName());
    }

    public function test_payment_recorded_offline_keeps_the_day_it_was_collected(): void
    {
        $payment = ['loan_id' => $this->loan->id, 'amount' => '100', 'collected_on' => '2026-12-14', 'submission_key' => (string) Str::uuid()];

        $this->as($this->collector)->postJson('/api/collector/payments', $payment)->assertCreated();
        $this->postJson('/api/collector/payments', $payment)->assertOk()->assertJsonPath('balance', '200.00');

        $transaction = Transaction::sole();
        $this->assertSame(['2026-12-14', 'Recorded offline, received on 12/16/2026'], [$transaction->date->toDateString(), $transaction->remarks]);
    }

    public function test_offline_payment_date_cannot_be_in_the_future_or_too_old(): void
    {
        $this->as($this->collector);

        foreach (['2026-12-17', '2026-11-15'] as $date) {
            $this->postJson('/api/collector/payments', ['loan_id' => $this->loan->id, 'amount' => '100', 'collected_on' => $date, 'submission_key' => (string) Str::uuid()])
                ->assertUnprocessable()->assertJsonValidationErrors('collected_on');
        }

        $this->assertDatabaseEmpty('tbl_transactions');
    }

    public function test_collector_cannot_pay_or_report_a_loan_of_another_collector(): void
    {
        $otherLoan = $this->loanFor(Borrower::factory()->create(), Collector::factory()->create());

        $this->as($this->collector)->postJson('/api/collector/payments', ['loan_id' => $otherLoan->id, 'amount' => 50, 'submission_key' => (string) Str::uuid()])
            ->assertUnprocessable()->assertJsonValidationErrors('loan_id');
        $this->postJson('/api/concerns', ['loan_id' => $otherLoan->id, 'concern_type' => 'Unable to Pay', 'remarks' => 'No income'])
            ->assertUnprocessable()->assertJsonValidationErrors('loan_id');

        $this->assertDatabaseEmpty('tbl_transactions');
        $this->assertDatabaseEmpty('tbl_concern_reports');
    }

    public function test_concern_report_notifies_staff_who_can_review_it(): void
    {
        $this->withoutVite();
        $staff = User::factory()->for(Role::factory()->create(['views' => [Module::Concerns->value]]))->create();
        User::factory()->create();

        $this->as($this->collector)->postJson('/api/concerns', ['loan_id' => $this->loan->id, 'concern_type' => 'Unable to Pay', 'remarks' => 'No income this week'])->assertCreated();

        $this->assertSame([$staff->id], Notification::where('type', 'concern')->pluck('user_id')->all());
        $concern = ConcernReport::sole();
        $this->app['auth']->forgetGuards();
        $this->withoutToken()->actingAs($staff, 'web')->get('/concerns')->assertSee('Lito Navarro')->assertSee('No income this week');
        $this->put("/concerns/{$concern->id}", ['status' => 'Resolved', 'notes' => 'Called the borrower'])->assertSessionHasNoErrors();
        $this->assertSame(['Resolved', 'Called the borrower', $staff->id], [$concern->refresh()->status, $concern->admin_notes, $concern->reviewed_by]);
        $this->putJson('/notifications/read')->assertNoContent();
        $this->assertSame(0, $staff->notifications()->where('status', '!=', 'read')->count());
    }

    public function test_borrower_sees_only_own_loans_and_payments(): void
    {
        $otherLoan = $this->loanFor(Borrower::factory()->create(), $this->collector);
        Transaction::factory()->for($otherLoan)->create();
        $ownPayment = Transaction::factory()->for($this->loan)->create(['amount' => 100]);

        $this->as($this->borrower)->getJson('/api/borrower/loans')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.number', $this->loan->number())->assertJsonCount(3, 'data.0.schedules');
        $this->getJson('/api/transactions')->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $ownPayment->reference_no);
        $this->getJson('/api/home')->assertJsonPath('nextPayment.date', '2026-12-16')->assertJsonPath('nextPayment.amount', '100.00');
    }

    public function test_each_mobile_role_is_kept_out_of_the_other_app(): void
    {
        $this->as($this->borrower)->getJson('/api/collector/loans')->assertForbidden();
        $this->postJson('/api/collector/payments', [])->assertForbidden();
        $this->postJson('/api/concerns', [])->assertForbidden();
        $this->as($this->collector)->getJson('/api/borrower/loans')->assertForbidden();
        $this->postJson('/api/loan-requests', [])->assertForbidden();
    }

    public function test_account_without_an_active_record_is_refused(): void
    {
        $this->borrower->forceFill(['archived_at' => now()])->save();

        $this->as($this->borrower)->getJson('/api/home')->assertForbidden();
    }

    public function test_borrower_can_have_one_pending_loan_request_with_the_office_interest_rate(): void
    {
        $this->as($this->borrower)->postJson('/api/loan-requests', ['amount' => 5000, 'term_weeks' => 12, 'interest_rate' => 0])->assertCreated();

        $loanRequest = LoanRequest::sole();
        $this->assertEquals([10, 12, $this->collector->id, $this->borrower->user_id],
            [$loanRequest->interest_rate, $loanRequest->term_weeks, $loanRequest->collector_id, $loanRequest->user_id]);
        $this->postJson('/api/loan-requests', ['amount' => 6000, 'term_weeks' => 12])->assertJsonValidationErrors('amount');
        $this->as($this->collector)->getJson('/api/home')->assertJsonCount(1, 'loanRequests');
    }

    public function test_user_updates_only_contact_details(): void
    {
        $this->as($this->borrower)->putJson('/api/profile', ['contact_no' => '09171234567', 'email' => 'lito@example.com', 'firstname' => 'Changed'])->assertNoContent();

        $this->getJson('/api/profile')->assertJsonPath('contact_no', '09171234567')->assertJsonPath('email', 'lito@example.com')->assertJsonPath('firstname', 'Lito');
        $this->putJson('/api/profile', ['contact_no' => '123'])->assertJsonValidationErrors('contact_no');
    }

    public function test_changing_the_password_needs_the_current_one_and_logs_out_other_devices(): void
    {
        $user = $this->borrower->user;
        $user->createToken('other device', $user->role->views);

        $this->as($this->borrower)->putJson('/api/profile/password', ['current_password' => 'wrong', 'password' => 'new-password', 'password_confirmation' => 'new-password'])
            ->assertJsonValidationErrors('current_password');
        $this->putJson('/api/profile/password', ['current_password' => 'password', 'password' => 'new-password', 'password_confirmation' => 'new-password'])->assertNoContent();

        $this->assertTrue(Hash::check('new-password', $user->refresh()->password));
        $this->assertSame(1, $user->tokens()->count());
    }

    public function test_reminders_are_sent_once_and_can_be_read_only_by_their_owner(): void
    {
        $this->artisan('loans:send-reminders')->assertSuccessful();
        $this->artisan('loans:send-reminders')->assertSuccessful();

        $notification = $this->borrower->user->notifications()->sole();
        $this->assertSame(['due-date', '2026-12-16'], [$notification->type, $notification->due_date->toDateString()]);
        $this->as($this->collector)->putJson("/api/notifications/{$notification->id}/read")->assertNotFound();
        $this->as($this->borrower)->putJson("/api/notifications/{$notification->id}/read")->assertNoContent();
        $this->getJson('/api/notifications')->assertJsonPath('data.0.isUnread', false)->assertJsonPath('data.0.type', 'Due Soon');
    }

    private function as(Collector|Borrower $person): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($person->user->createToken('mobile', $person->user->role->views)->plainTextToken);
    }

    private function loanFor(Borrower $borrower, Collector $collector): Loan
    {
        $loan = Loan::factory()->for($borrower)->for($collector)->create([
            'amount' => 300, 'weekly_fee' => 100, 'term_weeks' => 3, 'balance' => 300, 'due_date' => today(), 'status' => LoanStatus::Due,
        ]);

        foreach ([1, 2, 3] as $week) {
            PaymentSchedule::factory()->for($loan)->create(['week_no' => $week, 'due_date' => today()->addWeeks($week - 1), 'amount_due' => 100]);
        }

        return $loan;
    }
}
