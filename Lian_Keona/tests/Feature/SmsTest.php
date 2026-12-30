<?php

namespace Tests\Feature;

use App\Jobs\SendSms;
use App\Models\Borrower;
use App\Models\Collector;
use App\Models\Loan;
use App\Models\Notification;
use App\Models\PaymentConfirmation;
use App\Models\PaymentSchedule;
use App\Models\Role;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class SmsTest extends TestCase
{
    use RefreshDatabase;

    private Loan $loan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->travelTo('2026-12-16 10:00:00');
        Http::preventStrayRequests();
        $borrower = Borrower::factory()->create(['contact_no' => '+639123456789']);
        $this->loan = Loan::factory()->for($borrower)->create(['due_date' => today()->addDay()]);
        PaymentSchedule::factory()->for($this->loan)->create(['due_date' => today()->addDay(), 'amount_due' => 1100]);
        $this->actingAs(User::factory()->for(Role::factory()->create(['views' => ['sms', 'transactions']]))->create());
    }

    public function test_message_is_sent_through_the_gateway_and_its_delivery_status_is_recorded(): void
    {
        $this->connect(['*/messages' => Http::response([['message_id' => 77, 'status' => 'Queued']]), '*/messages/77*' => Http::response([['message_id' => 77, 'status' => 'Sent']])]);

        $this->post('/sms/send', ['borrowers' => [$this->loan->borrower_id], 'message' => 'Office is closed today.'])->assertSessionHasNoErrors()->assertRedirect('/sms/logs');

        Http::assertSent(fn (Request $request): bool => $request['number'] === '09123456789' && $request['message'] === 'Office is closed today.' && $request['apikey'] === 'key');
        $sms = Notification::sole();
        $this->assertSame(['sms', 'pending', '77', $this->loan->borrower_id], [$sms->channel, $sms->status, $sms->gateway_id, $sms->borrower_id]);

        $this->artisan('sms:refresh-status')->assertSuccessful();
        $this->assertSame('sent', $sms->refresh()->status);
        $this->get('/sms/logs?date=2026-12-16')->assertSee('Office is closed today.')->assertSee('Sent');
        $this->get('/sms/logs?date=2026-12-15')->assertDontSee('Office is closed today.');
    }

    public function test_refused_and_unanswered_messages_are_marked_as_failed_and_not_repeated(): void
    {
        $this->connect(['*' => Http::sequence()->push(['apikey' => ['invalid']], 500)->pushFailedConnection()]);

        foreach (['First', 'Second'] as $message) {
            $this->post('/sms/send', ['borrowers' => [$this->loan->borrower_id], 'message' => $message])->assertSessionHasNoErrors();
        }

        $this->assertSame(['failed', 'failed'], Notification::pluck('status')->all());
        Notification::each(fn (Notification $sms) => SendSms::dispatchSync($sms->id));
        $this->assertSame(['failed', 'failed'], Notification::pluck('status')->all());
        Http::assertSentCount(2);
    }

    public function test_nothing_is_sent_while_the_gateway_is_not_connected(): void
    {
        $this->post('/sms/send', ['borrowers' => [$this->loan->borrower_id], 'message' => 'Hello'])->assertSessionHasErrors('message');
        $this->pay();

        $this->assertSame(0, Notification::count());
    }

    public function test_message_that_the_gateway_would_ignore_is_rejected(): void
    {
        $this->connect();
        $this->post('/sms/send', ['borrowers' => [$this->loan->borrower_id], 'message' => 'Test message'])->assertSessionHasErrors('message');
        $this->post('/sms/send', ['borrowers' => [], 'message' => 'Hello'])->assertSessionHasErrors('borrowers');
        Http::assertNothingSent();
    }

    public function test_payment_confirmation_follows_the_setting(): void
    {
        $this->connect();
        Setting::saveValues(['notify_payment' => false]);
        $this->pay();
        Http::assertNothingSent();

        Setting::saveValues(['notify_payment' => true]);
        $this->pay();
        $this->assertStringContainsString(Transaction::latest('id')->first()->reference_no, Notification::sole()->message);
        $this->assertStringContainsString('Balance: 10,800.00', Notification::sole()->message);
    }

    public function test_due_reminder_is_sent_once_to_a_borrower_without_an_app_account(): void
    {
        $this->connect();
        $this->artisan('loans:send-reminders')->assertSuccessful();
        $this->artisan('loans:send-reminders')->assertSuccessful();

        $this->assertSame(['sms', 'due-date', 'sent'], array_values(Notification::sole()->only(['channel', 'type', 'status'])));
        $this->get('/sms/reminders')->assertSee('SMS Sent');
        $this->post("/sms/reminders/{$this->loan->id}")->assertSessionHasNoErrors();
        Http::assertSentCount(2);
    }

    public function test_borrower_sms_is_compared_with_the_collection_of_the_same_day(): void
    {
        $collector = Collector::factory()->create();
        $collect = fn (string $amount, string $date) => Transaction::factory()->for($this->loan)->create(['amount' => $amount, 'date' => $date])->forceFill(['collector_id' => $collector->id])->save();
        $collect('60.10', '2026-12-14');
        $collect('40.20', '2026-12-14');
        $collect('70', '2026-12-15');
        Transaction::factory()->for($this->loan)->create(['amount' => 50, 'date' => '2026-12-16']);

        foreach (['2026-12-14T09:00' => '100.30', '2026-12-15T09:00' => '100', '2026-12-16T09:00' => '50'] as $receivedAt => $amount) {
            $this->post('/sms/confirmations', ['loan_id' => $this->loan->id, 'amount' => $amount, 'received_at' => $receivedAt])->assertSessionHasNoErrors();
        }

        $response = $this->get('/sms')->assertOk();
        $this->assertSame(['All' => 3, 'Matched' => 1, 'Mismatch' => 1, 'Pending' => 1], $response->viewData('counts'));
        $this->assertSame(['Pending', 'Mismatch', 'Matched'], $response->viewData('matches')->getCollection()->map->status()->all());
        $this->assertCount(1, $this->get('/sms?status=Mismatch')->viewData('matches'));
        $this->get('/sms?from=2026-11-01')->assertSee('No matching records.');
        $this->get("/sms?loan={$this->loan->id}")->assertSee('Payment Pending');

        $this->post('/sms/confirmations', ['loan_id' => $this->loan->id, 'amount' => '70', 'received_at' => '2026-12-15T11:00']);
        $this->assertSame(3, PaymentConfirmation::count());
        $this->assertSame(2, $this->get('/sms')->viewData('counts')['Matched']);
        $this->post('/sms/confirmations', ['loan_id' => $this->loan->id, 'amount' => '70', 'received_at' => '2026-12-17T11:00'])->assertSessionHasErrors('received_at');
    }

    /**
     * @param  array<string, mixed>  $responses
     */
    private function connect(array $responses = []): void
    {
        config(['services.semaphore.key' => 'key']);
        Http::fake($responses ?: ['*' => Http::response([['message_id' => 1, 'status' => 'Sent']])]);
    }

    private function pay(): void
    {
        $this->post('/transactions/counter', [
            'loan_id' => $this->loan->id, 'amount' => '100', 'date' => today()->toDateString(), 'payment_method' => 'counter', 'submission_key' => (string) Str::uuid(),
        ])->assertSessionHasNoErrors();
    }
}
