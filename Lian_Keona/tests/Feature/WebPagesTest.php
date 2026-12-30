<?php

namespace Tests\Feature;

use App\Enums\Module;
use App\Models\Borrower;
use App\Models\Collector;
use App\Models\Loan;
use App\Models\PaymentSchedule;
use App\Models\Role;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class WebPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Borrower::factory()->create(['id' => 1021]);
        Collector::factory()->create(['id' => 1021]);
    }

    /**
     * @return array<string, array{string, string, Module}>
     */
    public static function pages(): array
    {
        return [
            'borrowers' => ['/borrowers', 'Create New Borrower', Module::Borrowers],
            'borrower profile' => ['/borrowers/1021/profile', 'Personal Details', Module::Borrowers],
            'borrower loans' => ['/borrowers/1021/loans', 'Loaned Amount', Module::Borrowers],
            'borrower documents' => ['/borrowers/1021', 'Upload Document', Module::Borrowers],
            'borrower payments' => ['/borrowers/1021/payments', 'Payment Method', Module::Borrowers],
            'collectors' => ['/collectors', 'Create New Collector', Module::Collectors],
            'concerns' => ['/concerns', 'Collector Concern Reports', Module::Concerns],
            'loans' => ['/loans', 'Borrowers Count', Module::Loans],
            'collector loans' => ['/loans/collector/1021', 'Weekly Quota', Module::Loans],
            'loan requests' => ['/loans/requests', 'Borrower Fullname', Module::Loans],
            'record payment' => ['/transactions', 'New Outstanding Balance', Module::Transactions],
            'payment history' => ['/transactions/history', 'Receipt No.', Module::Transactions],
            'daily cash' => ['/transactions/daily-cash', 'Total Collected', Module::Transactions],
            'reports' => ['/reports', 'Report Filters', Module::Reports],
            'archived borrowers' => ['/archive', 'Date Archived', Module::Archive],
            'archived collectors' => ['/archive/collectors', 'Collector Name', Module::Archive],
            'archived loans' => ['/archive/loans', 'Loan No.', Module::Archive],
            'users' => ['/users', 'Create New User', Module::Users],
            'roles' => ['/roles', 'Viewed Features', Module::Roles],
            'settings' => ['/settings', 'General Information', Module::Settings],
            'backup' => ['/settings/backup', 'Create Backup', Module::Settings],
            'system logs' => ['/settings/logs', 'No system activity has been recorded yet.', Module::Settings],
            'sms' => ['/sms', 'Payment Confirmation', Module::Sms],
            'sms logs' => ['/sms/logs', 'Delivery Status', Module::Sms],
            'remittances' => ['/remittances', 'Left to Remit', Module::Loans],
            'due soon' => ['/sms/reminders', 'Due In', Module::Sms],
            'overdue' => ['/sms/reminders/overdue', 'Days Overdue', Module::Sms],
            'reminder schedule' => ['/sms/reminders/schedule', 'Mark as overdue after', Module::Sms],
        ];
    }

    #[DataProvider('pages')]
    public function test_page_opens_only_for_roles_with_its_module(string $url, string $text, Module $module): void
    {
        $this->actingAs($this->userWith($module))->get($url)->assertOk()->assertSee($text);

        $otherModule = $module === Module::Dashboard ? Module::Reports : Module::Dashboard;
        $this->actingAs($this->userWith($otherModule))->get($url)->assertForbidden();
    }

    public function test_archive_button_shows_access_denied_without_the_archive_module(): void
    {
        $this->actingAs($this->userWith(Module::Borrowers))->get('/borrowers')
            ->assertSee('data-bs-target="#access-denied-modal"', false)
            ->assertDontSee('data-bs-target="#archive-modal"', false);

        $this->actingAs($this->userWith(Module::Borrowers, Module::Archive))->get('/borrowers')
            ->assertSee('data-bs-target="#archive-modal"', false);
    }

    public function test_record_menu_opens_the_first_permitted_record_page(): void
    {
        $menu = $this->actingAs($this->userWith(Module::Collectors))->getJson('/menu')->json('data');

        $this->assertCount(1, $menu);
        $this->assertSame(['Collector'], array_column($menu[0]['children'], 'label'));
        $this->assertSame(route('collectors.index'), $menu[0]['url']);
    }

    public function test_weekly_chart_groups_schedules_and_payments_by_week(): void
    {
        $loan = Loan::factory()->create();
        PaymentSchedule::factory()->for($loan)->create(['due_date' => '2026-10-07', 'amount_due' => 500]);
        PaymentSchedule::factory()->for($loan)->create(['week_no' => 2, 'due_date' => '2026-10-08', 'amount_due' => 700]);
        PaymentSchedule::factory()->for($loan)->create(['week_no' => 3, 'due_date' => '2026-10-11', 'amount_due' => 900]);
        Transaction::factory()->for($loan)->create(['date' => '2026-10-10', 'amount' => 650]);

        $weeks = $this->actingAs($this->userWith(Module::Dashboard))
            ->get('/dashboard?from=2026-10-01&to=2026-10-10')->assertOk()->viewData('weeks');

        $this->assertEquals([
            ['label' => 'Wk 1', 'expected' => 500, 'collected' => 0],
            ['label' => 'Wk 2', 'expected' => 700, 'collected' => 650],
        ], $weeks);
    }

    public function test_dashboard_rejects_invalid_periods(): void
    {
        $this->actingAs($this->userWith(Module::Dashboard));

        $this->get('/dashboard?from=2026-10-10&to=2026-10-01')->assertSessionHasErrors('to');
        $this->get('/dashboard?from=2026-01-01&to=2026-12-31')->assertSessionHasErrors('to');
        $this->get('/dashboard?from=invalid&to=2026-12-31')->assertSessionHasErrors('from');
    }

    private function userWith(Module ...$modules): User
    {
        $role = Role::factory()->create(['views' => array_column($modules, 'value')]);

        return User::factory()->for($role)->create();
    }
}
