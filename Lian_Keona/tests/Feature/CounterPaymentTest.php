<?php

namespace Tests\Feature;

use App\Enums\LoanStatus;
use App\Enums\Module;
use App\Models\Loan;
use App\Models\PaymentSchedule;
use App\Models\Role;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class CounterPaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->travelTo('2026-12-16 10:00:00');
    }

    public function test_payment_covers_the_oldest_weeks_first(): void
    {
        $loan = $this->loan();
        $staff = $this->userWith(Module::Transactions);

        $this->actingAs($staff)->post('/transactions/counter', $this->payment($loan, ['amount' => '150.50']))
            ->assertSessionHasNoErrors()->assertRedirect('/transactions');

        $loan->refresh();
        $this->assertSame(['149.50', LoanStatus::Active, '2026-12-23'], [$loan->balance, $loan->status, $loan->due_date->toDateString()]);
        $this->assertSame([['100.00', 'Paid'], ['50.50', 'Pending'], ['0.00', 'Pending']],
            $loan->schedules()->orderBy('week_no')->get()->map(fn ($week) => [$week->amount_paid, $week->status])->all());
        $transaction = Transaction::sole();
        $receiptNumber = sprintf('OR-2026-%06d', $transaction->id);
        $this->assertSame([$receiptNumber, $staff->id, 'posted'], [$transaction->reference_no, $transaction->received_by, $transaction->status]);
        $this->assertDatabaseHas('tbl_logs', ['user_id' => $staff->id, 'action' => 'payment recorded']);
        $this->get('/transactions/history?search='.$loan->number())->assertSee($receiptNumber);
        $this->get('/transactions/daily-cash')->assertSee('₱150.50');
    }

    public function test_paying_the_balance_closes_the_loan(): void
    {
        $loan = $this->loan();
        $this->actingAs($this->userWith(Module::Transactions));

        $this->post('/transactions/counter', $this->payment($loan, ['amount' => '300', 'print' => '1']))->assertRedirect('/transactions/'.Transaction::sole()->id.'/receipt');
        $this->get('/transactions/'.Transaction::sole()->id.'/receipt')->assertOk()->assertSee('₱300.00');

        $this->assertSame([LoanStatus::FullyPaid, '0.00', null], [$loan->refresh()->status, $loan->balance, $loan->due_date]);
        $this->post('/transactions/counter', $this->payment($loan, ['amount' => '1']))->assertSessionHasErrors('amount');
    }

    public function test_sending_the_same_form_twice_records_one_payment(): void
    {
        $loan = $this->loan();
        $payment = $this->payment($loan);
        $this->actingAs($this->userWith(Module::Transactions));

        $this->post('/transactions/counter', $payment);
        $this->post('/transactions/counter', $payment)->assertRedirect('/transactions');

        $this->assertDatabaseCount('tbl_transactions', 1);
        $this->assertSame('200.00', $loan->refresh()->balance);
    }

    #[TestWith(['amount', '0'])]
    #[TestWith(['amount', '-5'])]
    #[TestWith(['amount', 'abc'])]
    #[TestWith(['amount', '300.01'])]
    #[TestWith(['date', '2026-12-17'])]
    #[TestWith(['payment_method', 'online'])]
    public function test_invalid_payment_changes_nothing(string $field, string $value): void
    {
        $loan = $this->loan();

        $this->actingAs($this->userWith(Module::Transactions))
            ->post('/transactions/counter', $this->payment($loan, [$field => $value]))->assertSessionHasErrors($field);

        $this->assertDatabaseEmpty('tbl_transactions');
        $this->assertSame('300.00', $loan->refresh()->balance);
    }

    public function test_rejected_payment_keeps_the_chosen_loan(): void
    {
        $this->loan();
        $chosen = $this->loan();
        $this->actingAs($this->userWith(Module::Transactions));

        $this->from('/transactions')->followingRedirects()
            ->post('/transactions/counter', $this->payment($chosen, ['amount' => '999']))
            ->assertSee('data-old-loan="'.$chosen->id.'"', false);
    }

    public function test_attached_receipt_is_kept_private(): void
    {
        Storage::fake('local');
        $loan = $this->loan();
        $this->actingAs($this->userWith(Module::Transactions));

        $this->post('/transactions/counter', $this->payment($loan, ['receipt' => UploadedFile::fake()->create('slip.pdf', 10, 'application/pdf')]))->assertSessionHasNoErrors();
        $attachmentUrl = '/transactions/'.Transaction::sole()->id.'/attachment';
        $this->get($attachmentUrl)->assertOk();
        $this->post('/transactions/counter', $this->payment($loan, ['amount' => '999', 'receipt' => UploadedFile::fake()->create('slip.pdf', 10, 'application/pdf')]))->assertSessionHasErrors('amount');
        $this->assertCount(1, Storage::disk('local')->allFiles());

        $this->actingAs($this->userWith(Module::Dashboard))->get($attachmentUrl)->assertForbidden();
        $this->post('/transactions/counter', $this->payment($loan))->assertForbidden();
    }

    private function loan(): Loan
    {
        $loan = Loan::factory()->create(['amount' => 300, 'balance' => 300, 'weekly_fee' => 100]);

        foreach (['2026-12-16', '2026-12-23', '2026-12-30'] as $index => $date) {
            PaymentSchedule::factory()->for($loan)->create(['week_no' => $index + 1, 'due_date' => $date, 'amount_due' => 100]);
        }

        return $loan;
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    private function payment(Loan $loan, array $changes = []): array
    {
        return ['loan_id' => $loan->id, 'amount' => '100', 'date' => '2026-12-16', 'payment_method' => 'counter', 'submission_key' => (string) Str::uuid(), ...$changes];
    }

    private function userWith(Module ...$modules): User
    {
        return User::factory()->for(Role::factory()->create(['views' => array_column($modules, 'value')]))->create();
    }
}
