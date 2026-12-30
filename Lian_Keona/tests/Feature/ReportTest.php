<?php

namespace Tests\Feature;

use App\Enums\LoanStatus;
use App\Enums\ReportType;
use App\Models\ActivityLog;
use App\Models\Borrower;
use App\Models\Collector;
use App\Models\Loan;
use App\Models\PaymentSchedule;
use App\Models\Report;
use App\Models\Role;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->travelTo('2026-12-26 09:00:00');
        $this->staff = User::factory()->for(Role::factory()->create(['views' => ['dashboard', 'reports']]))->create();
        $this->actingAs($this->staff);
    }

    /**
     * @return array<string, array{ReportType}>
     */
    public static function types(): array
    {
        return array_column(array_map(fn (ReportType $type): array => [$type->value, [$type]], ReportType::cases()), 1, 0);
    }

    #[DataProvider('types')]
    public function test_every_report_can_be_generated_previewed_and_exported(ReportType $type): void
    {
        $loan = Loan::factory()->for(Collector::factory())->create();
        PaymentSchedule::factory()->for($loan)->create(['due_date' => '2026-12-20']);
        Transaction::factory()->for($loan)->create();
        ActivityLog::record($this->staff, 'record archived', 'Archived a loan');

        $this->post('/reports/generate', $this->choices($type))->assertSessionHasNoErrors()->assertRedirect('/reports/1/preview');

        $this->get('/reports/1/preview')->assertOk()->assertSee('data-open', false)->assertSee($type->label())->assertDontSee('No records for this report.');
        $this->assertStringStartsWith('%PDF', $this->get('/reports/1/export')->assertOk()->getContent());
        $this->get('/reports/1/export?format=Excel')->assertOk()->assertDownload("{$type->value}".$this->suffix($type).'-1.xlsx');
        $this->assertSame(2, ActivityLog::where('action', 'report exported')->count());
    }

    public function test_collection_report_uses_the_period_and_filters(): void
    {
        $collector = Collector::factory()->create();
        $loan = Loan::factory()->for($collector)->create();
        Transaction::factory()->for($loan)->create(['amount' => 100, 'date' => '2026-12-01']);
        Transaction::factory()->for($loan)->create(['amount' => 200, 'date' => '2026-12-31', 'payment_method' => 'collector', 'collector_id' => $collector->id]);
        Transaction::factory()->for($loan)->create(['amount' => 400, 'date' => '2026-11-30']);
        Transaction::factory()->for($loan)->create(['amount' => 800, 'date' => '2026-12-05', 'status' => 'voided']);

        $all = $this->resultOf(ReportType::Collection);
        $this->assertSame(['Number of Payments' => 2, 'Counter' => 100.0, 'Collector' => 200.0, 'Online' => 0.0, 'Total Collected' => 300.0], $all['summary']);
        $this->assertSame([['12/01/2026', 1, 100.0, 0.0, 0.0, 100.0], ['12/31/2026', 1, 0.0, 200.0, 0.0, 200.0]], $all['rows']);

        $this->assertSame(200.0, $this->resultOf(ReportType::Collection, ['collector_id' => $collector->id])['summary']['Total Collected']);
        $this->assertSame(100.0, $this->resultOf(ReportType::Collection, ['channel' => 'Counter'])['summary']['Total Collected']);
        $this->assertSame(0.0, $this->resultOf(ReportType::Collection, ['loan_status' => 'Overdue'])['summary']['Total Collected']);
    }

    public function test_overdue_report_groups_unpaid_weeks_by_days_late(): void
    {
        $loan = Loan::factory()->create(['status' => LoanStatus::Overdue]);

        foreach (['2026-12-26', '2026-12-19', '2026-12-18', '2026-11-26', '2026-11-25'] as $week => $dueDate) {
            PaymentSchedule::factory()->for($loan)->create(['week_no' => $week + 1, 'due_date' => $dueDate, 'amount_due' => 100 * 2 ** $week, 'amount_paid' => 50]);
        }

        $this->assertSame([
            'Overdue Loans' => 1, '1-7 Days Late' => 150.0, '8-30 Days Late' => 1100.0, '31+ Days Late' => 1550.0, 'Total Overdue' => 2800.0,
        ], $this->resultOf(ReportType::OverdueAging)['summary']);
    }

    public function test_borrower_status_report_counts_every_status_once(): void
    {
        Borrower::factory()->create();
        Borrower::factory()->create()->archive($this->staff, 'Moved out of area');
        Loan::factory()->create(['status' => LoanStatus::Due]);
        Loan::factory()->create(['status' => LoanStatus::Overdue]);
        Loan::factory()->create(['status' => LoanStatus::FullyPaid, 'balance' => 0]);

        $this->assertSame(
            ['Total Borrowers' => 5, 'Active' => 1, 'Overdue' => 1, 'Fully Paid' => 1, 'No Loan' => 1, 'Archived' => 1],
            $this->resultOf(ReportType::BorrowerStatus)['summary'],
        );
    }

    public function test_unused_filters_are_not_stored_and_invalid_choices_are_rejected(): void
    {
        $this->post('/reports/generate', $this->choices(ReportType::DailyCash, ['channel' => 'Online']))->assertSessionHasNoErrors();
        $this->assertNull(Report::sole()->channel);

        $this->post('/reports/generate', $this->choices(ReportType::DailyCash, ['date_to' => '2026-11-01']))->assertSessionHasErrors('date_to');
        $this->post('/reports/generate', [...$this->choices(ReportType::DailyCash), 'type' => 'unknown'])->assertSessionHasErrors('type');
    }

    public function test_excel_keeps_numbers_and_never_writes_a_name_as_a_formula(): void
    {
        $loan = Loan::factory()->for(Borrower::factory()->state(['lastname' => '=1+1', 'middlename' => null]))->create();
        Transaction::factory()->for($loan)->create(['amount' => 1234.5]);
        $this->post('/reports/generate', $this->choices(ReportType::PaymentHistory, ['format' => 'Excel']));

        $sheet = IOFactory::load($this->get('/reports/1/export')->assertOk()->baseResponse->getFile()->getPathname())->getActiveSheet();
        $lastRow = $sheet->getHighestRow();

        $this->assertStringStartsWith('=1+1', $sheet->getCell("C{$lastRow}")->getValue());
        $this->assertSame('s', $sheet->getCell("C{$lastRow}")->getDataType());
        $this->assertSame(1234.5, $sheet->getCell("G{$lastRow}")->getValue());
    }

    public function test_dashboard_export_needs_the_reports_module(): void
    {
        $this->assertStringStartsWith('%PDF', $this->get('/dashboard/export?from=2026-12-01&to=2026-12-31')->assertOk()->getContent());

        $this->actingAs(User::factory()->for(Role::factory()->create(['views' => ['dashboard']]))->create());
        $this->get('/dashboard/export')->assertForbidden();
        $this->get('/dashboard')->assertOk()->assertDontSee('Export PDF');
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    private function choices(ReportType $type, array $changes = []): array
    {
        return ['type' => $type->value, 'date_from' => '2026-12-01', 'date_to' => '2026-12-31', 'format' => 'PDF', ...$changes];
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array{summary: array<string, mixed>, rows: list<mixed>}
     */
    private function resultOf(ReportType $type, array $changes = []): array
    {
        $response = $this->post('/reports/generate', $this->choices($type, $changes))->assertSessionHasNoErrors();

        return $this->get($response->headers->get('Location'))->assertOk()->viewData('result');
    }

    private function suffix(ReportType $type): string
    {
        return substr(str($type->label())->slug()->toString(), strlen($type->value));
    }
}
