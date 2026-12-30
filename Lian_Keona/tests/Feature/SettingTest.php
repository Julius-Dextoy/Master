<?php

namespace Tests\Feature;

use App\Enums\LoanStatus;
use App\Models\Borrower;
use App\Models\Loan;
use App\Models\LoanRequest;
use App\Models\Notification;
use App\Models\PaymentSchedule;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SettingTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->owner = User::factory()->for(Role::factory()->create(['views' => ['dashboard', 'loans', 'users', 'settings', 'sms']]))->create();
        $this->actingAs($this->owner);
    }

    public function test_each_section_is_saved_and_shown(): void
    {
        $this->put('/settings', ['section' => 'general', 'system_name' => 'Lian Keona', 'organization_name' => 'LK', 'address' => 'Tagbilaran', 'contact_number' => '+639123456789', 'email' => 'office@example.com'])->assertSessionHasNoErrors();
        $this->put('/settings', ['section' => 'application', 'max_renewals' => 2, 'interest_rate' => '7.50'])->assertSessionHasNoErrors();
        $this->put('/settings', ['section' => 'notifications', 'notify_due' => '1'])->assertSessionHasNoErrors();

        $this->assertSame(['Lian Keona', '7.50', '1', '0'], array_map(Setting::read(...), ['system_name', 'interest_rate', 'notify_due', 'notify_payment']));
        $this->get('/settings')->assertSee('value="Lian Keona"', false)->assertSee('value="7.50"', false);
        $this->get('/loans')->assertSee('value="7.50"', false);
    }

    public function test_invalid_settings_are_rejected(): void
    {
        $this->put('/settings', ['section' => 'unknown'])->assertSessionHasErrors('section');
        $this->put('/settings', ['section' => 'application', 'max_renewals' => -1, 'interest_rate' => 101])->assertSessionHasErrors(['max_renewals', 'interest_rate']);
        $this->put('/settings', ['section' => 'security', 'min_password_length' => 4, 'session_timeout' => 5])->assertSessionHasErrors(['min_password_length', 'session_timeout']);

        $this->assertDatabaseEmpty('tbl_settings');
    }

    public function test_only_the_settings_module_can_change_settings(): void
    {
        $this->actingAs(User::factory()->for(Role::factory()->create(['views' => ['sms']]))->create());

        $this->put('/settings', ['section' => 'application', 'max_renewals' => 1, 'interest_rate' => 1])->assertForbidden();
        $this->put('/settings/reminders', ['reminder_days' => 5, 'overdue_days' => 1])->assertSessionHasNoErrors();
        $this->assertSame('5', Setting::read('reminder_days'));
    }

    public function test_security_settings_are_enforced(): void
    {
        $this->put('/settings', ['section' => 'security', 'min_password_length' => 12, 'session_timeout' => 30])->assertSessionHasNoErrors();
        $this->post('/users', ['username' => 'short', 'password' => 'only-eight', 'role_id' => $this->owner->role_id, 'status' => 'Active'])->assertSessionHasErrors('password');
        $this->assertSame(30, config('session.lifetime'));

        DB::table('sessions')->insert(['id' => 'other-device', 'user_id' => $this->owner->id, 'payload' => '', 'last_activity' => time()]);
        $this->owner->update(['password' => 'secret-password']);
        $this->post('/logout');
        $this->post('/login', ['username' => $this->owner->username, 'password' => 'secret-password'])->assertRedirect('/dashboard');
        $this->assertDatabaseMissing('sessions', ['id' => 'other-device']);
    }

    public function test_renewals_stop_at_the_maximum(): void
    {
        $loan = Loan::factory()->create(['status' => LoanStatus::FullyPaid, 'balance' => 0]);
        $loan->forceFill(['renewal_count' => 3])->save();

        $this->post("/loans/{$loan->id}/reloan")->assertSessionHasErrors('loan');
        $this->assertSame(0, LoanRequest::count());

        Setting::saveValues(['max_renewals' => 4]);
        $this->post("/loans/{$loan->id}/reloan")->assertSessionHasNoErrors();
    }

    public function test_overdue_days_delay_the_overdue_status_in_both_directions(): void
    {
        $loan = $this->loanDue(-2);

        $this->put('/settings/reminders', ['reminder_days' => 3, 'overdue_days' => 1])->assertSessionHasNoErrors();
        $this->assertSame(LoanStatus::Overdue, $loan->refresh()->status);
        $this->get('/sms/reminders/overdue')->assertSee('Overdue (1)')->assertSee('2 days');

        $this->put('/settings/reminders', ['reminder_days' => 3, 'overdue_days' => 3])->assertSessionHasNoErrors();
        $this->assertSame([LoanStatus::Due, 'Pending'], [$loan->refresh()->status, $loan->schedules()->sole()->status]);
        $this->get('/sms/reminders')->assertSee('Due Soon (1)')->assertSee('2 days ago');
    }

    public function test_due_lists_follow_the_reminder_period(): void
    {
        $near = $this->loanDue(3);
        $far = $this->loanDue(4);

        $this->get('/sms/reminders')->assertSee($near->number())->assertSee('In 3 days')->assertDontSee($far->number());
        Setting::saveValues(['reminder_days' => 4]);
        $this->get('/sms/reminders')->assertSee('Due Soon (2)');
    }

    public function test_reminder_is_sent_to_the_app_only_when_the_borrower_has_an_account(): void
    {
        $loan = $this->loanDue(1);
        $this->post("/sms/reminders/{$loan->id}")->assertSessionHasErrors('reminder');
        $this->assertSame(0, Notification::count());

        $loan->borrower->user()->associate(User::factory()->create())->save();
        $this->post("/sms/reminders/{$loan->id}")->assertSessionHasNoErrors();
        $this->assertSame([$loan->borrower->user_id, 'due-date'], [Notification::sole()->user_id, Notification::sole()->type]);
        $this->get('/sms/reminders')->assertSee('App Sent');
    }

    public function test_daily_reminders_follow_the_recipients_and_the_switch(): void
    {
        $borrowerUser = User::factory()->create();
        $staff = User::factory()->for(Role::factory()->create(['views' => ['loans']]))->create();
        $this->loanDue(1, $borrowerUser);

        Setting::saveValues(['notify_due' => false]);
        $this->artisan('loans:send-reminders')->assertSuccessful();
        $this->assertSame(0, Notification::count());

        Setting::saveValues(['notify_due' => true, 'remind_owner' => false, 'remind_borrower' => false]);
        $this->artisan('loans:send-reminders')->assertSuccessful();
        $this->assertSame([$staff->id], Notification::pluck('user_id')->all());
    }

    public function test_new_account_notifies_the_user_managers(): void
    {
        $account = fn (string $name): array => ['username' => $name, 'password' => 'secret-password', 'role_id' => $this->owner->role_id, 'status' => 'Active'];
        Setting::saveValues(['notify_new_user' => false]);
        $this->post('/users', $account('first'))->assertSessionHasNoErrors();
        $this->assertSame(0, Notification::count());

        Setting::saveValues(['notify_new_user' => true]);
        $this->post('/users', $account('second'))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('tbl_notifications', ['user_id' => $this->owner->id, 'loan_id' => null, 'type' => 'user']);
        $this->get('/users')->assertSee('New User');
    }

    private function loanDue(int $days, ?User $borrowerUser = null): Loan
    {
        $borrower = Borrower::factory()->create(['user_id' => $borrowerUser?->id]);
        $loan = Loan::factory()->for($borrower)->create(['due_date' => today()->addDays($days)]);
        PaymentSchedule::factory()->for($loan)->create(['due_date' => today()->addDays($days)]);

        return $loan;
    }
}
