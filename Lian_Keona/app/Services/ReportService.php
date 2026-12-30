<?php

namespace App\Services;

use App\Enums\LoanStatus;
use App\Enums\PaymentMethod;
use App\Enums\ReportType;
use App\Models\ActivityLog;
use App\Models\Borrower;
use App\Models\Collector;
use App\Models\ConcernReport;
use App\Models\Loan;
use App\Models\PaymentSchedule;
use App\Models\Remittance;
use App\Models\Report;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Builds the reports from the lending records. Money is returned as float and counts as int, so that
 * the page and the PDF can format them while Excel keeps real numbers.
 *
 * @phpstan-type ReportResult array{summary: array<string, int|float|string>, columns: list<string>, rows: list<list<int|float|string>>}
 */
class ReportService
{
    /**
     * @return ReportResult
     */
    public function build(Report $report): array
    {
        return match ($report->type) {
            ReportType::LoanPortfolio => $this->loanPortfolio($report),
            ReportType::Collection => $this->collection($report),
            ReportType::OverdueAging => $this->overdueAging($report),
            ReportType::BorrowerStatus => $this->borrowerStatus($report),
            ReportType::PaymentHistory => $this->paymentHistory($report),
            ReportType::DailyCash => $this->dailyCash($report),
            ReportType::CollectorPerformance => $this->collectorPerformance($report),
            ReportType::ArchiveActivity => $this->archiveActivity($report),
        };
    }

    /**
     * Loans released up to the end of the period, with their current balance and status.
     *
     * @return ReportResult
     */
    private function loanPortfolio(Report $report): array
    {
        $loans = $this->filterLoans(Loan::listed(), $report)
            ->where('start_date', '<', $report->date_to->addDay()->toDateString())
            ->with('borrower', 'collector')->orderBy('id')->get();
        $openLoans = $loans->where('status', '!=', LoanStatus::FullyPaid);
        $unpaid = PaymentSchedule::query()
            ->whereHas('loan', fn (Builder $query) => $this->filterLoans($query->open(), $report)
                ->where('start_date', '<', $report->date_to->addDay()->toDateString()))
            ->where('due_date', '<', today()->toDateString())->get();

        return [
            'summary' => [
                'Total Active Borrowers' => $openLoans->unique('borrower_id')->count(),
                'Total Active Loans' => $openLoans->count(),
                'Remaining Balances' => $this->total($openLoans, 'balance'),
                'Outstanding Payments' => $this->total($unpaid, 'amount_due') - $this->total($unpaid, 'amount_paid'),
                'Total Collected' => (float) $this->payments($report)->sum('amount'),
                'Pending Remittance' => (float) Remittance::where('status', 'Pending')
                    ->when($report->collector_id, fn (Builder $query, int $id) => $query->where('collector_id', $id))->sum('amount'),
            ],
            'columns' => ['Loan No.', 'Borrower', 'Collector', 'Start Date', 'Status', 'Loan Amount', 'Balance'],
            'rows' => $loans->map(fn (Loan $loan): array => [
                $loan->number(), $loan->borrower->listName(), $loan->collector?->listName() ?? '—',
                $loan->start_date->format('m/d/Y'), $loan->status->value, (float) $loan->amount, (float) $loan->balance,
            ])->values()->all(),
        ];
    }

    /**
     * @return ReportResult
     */
    private function collection(Report $report): array
    {
        $payments = $this->payments($report)->orderBy('date')->get();

        return [
            'summary' => ['Number of Payments' => $payments->count(), ...$this->channelTotals($payments), 'Total Collected' => $this->total($payments, 'amount')],
            'columns' => ['Date', 'Payments', 'Counter', 'Collector', 'Online', 'Total'],
            'rows' => $payments->groupBy(fn (Transaction $payment): string => $payment->date->format('m/d/Y'))
                ->map(fn (Collection $day, string $date): array => [
                    $date, $day->count(), ...array_values($this->channelTotals($day)), $this->total($day, 'amount'),
                ])->values()->all(),
        ];
    }

    /**
     * Unpaid weeks of open loans, grouped by how many days they are late.
     *
     * @return ReportResult
     */
    private function overdueAging(Report $report): array
    {
        $asOf = $report->asOf();
        $loans = $this->filterLoans(Loan::open(), $report)
            ->with(['borrower', 'collector', 'schedules' => fn ($query) => $query->where('status', '!=', 'Paid')
                ->where('due_date', '<', $asOf->toDateString())->orderBy('due_date')])
            ->orderBy('id')->get()->filter(fn (Loan $loan): bool => $loan->schedules->isNotEmpty());
        $rows = $loans->map(function (Loan $loan) use ($asOf): array {
            $buckets = [0.0, 0.0, 0.0];

            foreach ($loan->schedules as $schedule) {
                $days = (int) $schedule->due_date->diffInDays($asOf);
                $buckets[$days <= 7 ? 0 : ($days <= 30 ? 1 : 2)] += $schedule->amount_due - $schedule->amount_paid;
            }

            return [
                $loan->number(), $loan->borrower->listName(), $loan->collector?->listName() ?? '—',
                (int) $loan->schedules->first()->due_date->diffInDays($asOf),
                ...array_map(fn (float $amount): float => round($amount, 2), $buckets), round(array_sum($buckets), 2),
            ];
        })->sortByDesc(3)->values();

        return [
            'summary' => [
                'Overdue Loans' => $rows->count(),
                '1-7 Days Late' => round((float) $rows->sum(4), 2),
                '8-30 Days Late' => round((float) $rows->sum(5), 2),
                '31+ Days Late' => round((float) $rows->sum(6), 2),
                'Total Overdue' => round((float) $rows->sum(7), 2),
            ],
            'columns' => ['Loan No.', 'Borrower', 'Collector', 'Days Late', '1-7 Days', '8-30 Days', '31+ Days', 'Total Overdue'],
            'rows' => $rows->all(),
        ];
    }

    /**
     * @return ReportResult
     */
    private function borrowerStatus(Report $report): array
    {
        $rows = Borrower::query()
            ->when($report->collector_id, fn (Builder $query, int $id) => $query->whereRelation('loans', 'collector_id', $id))
            ->with(['loans' => fn ($query) => $query->listed()])
            ->orderBy('lastname')->orderBy('firstname')->get()
            ->map(fn (Borrower $borrower): array => [
                $borrower->id, $borrower->listName(), $borrower->address(), $borrower->contact_no,
                $borrower->loans->where('status', '!=', LoanStatus::FullyPaid)->count(),
                $this->statusOf($borrower), $this->total($borrower->loans, 'balance'),
            ])
            ->when($report->loan_status, fn (Collection $rows, string $status) => $rows->where(5, $status))->values();
        $counts = $rows->countBy(5);

        return [
            'summary' => [
                'Total Borrowers' => $rows->count(),
                ...collect(['Active', 'Overdue', 'Fully Paid', 'No Loan', 'Archived'])
                    ->mapWithKeys(fn (string $status): array => [$status => $counts[$status] ?? 0])->all(),
            ],
            'columns' => ['ID', 'Borrower', 'Address', 'Contact No.', 'Open Loans', 'Status', 'Balance'],
            'rows' => $rows->all(),
        ];
    }

    /**
     * @return ReportResult
     */
    private function paymentHistory(Report $report): array
    {
        $payments = $this->payments($report)->with('loan.borrower', 'receiver', 'collector')->orderBy('date')->orderBy('id')->get();

        return [
            'summary' => ['Number of Payments' => $payments->count(), 'Total Paid' => $this->total($payments, 'amount')],
            'columns' => ['Receipt No.', 'Date', 'Borrower', 'Loan No.', 'Payment Method', 'Recorded By', 'Amount'],
            'rows' => $payments->map(fn (Transaction $payment): array => [
                $payment->reference_no, $payment->date->format('m/d/Y'), $payment->loan->borrower->listName(), $payment->loan->number(),
                $payment->payment_method->label(), $payment->recordedBy(), (float) $payment->amount,
            ])->all(),
        ];
    }

    /**
     * @return ReportResult
     */
    private function dailyCash(Report $report): array
    {
        $payments = $this->payments($report)->atCounter()->with('receiver')->orderBy('date')->get();
        $amounts = fn (Collection $payments): array => [
            $this->total($payments->where('payment_method', PaymentMethod::Counter), 'amount'),
            $this->total($payments->where('payment_method', PaymentMethod::CounterGcash), 'amount'),
            $this->total($payments, 'amount'),
        ];
        [$cash, $gcash, $total] = $amounts($payments);

        return [
            'summary' => ['Number of Payments' => $payments->count(), 'Cash' => $cash, 'GCash' => $gcash, 'Total Collected' => $total],
            'columns' => ['Date', 'Received By', 'Payments', 'Cash', 'GCash', 'Total'],
            'rows' => $payments->groupBy(fn (Transaction $payment): string => "{$payment->date->toDateString()}|{$payment->received_by}")
                ->map(fn (Collection $group): array => [
                    $group->first()->date->format('m/d/Y'), $group->first()->receiver?->username ?? '—', $group->count(), ...$amounts($group),
                ])->values()->all(),
        ];
    }

    /**
     * @return ReportResult
     */
    private function collectorPerformance(Report $report): array
    {
        $collected = $this->payments($report)->whereNotNull('collector_id')
            ->selectRaw('collector_id, COUNT(*) as payments, SUM(amount) as total')->groupBy('collector_id')->get()->keyBy('collector_id');
        $concerns = ConcernReport::query()
            ->where('created_at', '>=', $report->date_from)->where('created_at', '<', $report->date_to->addDay())
            ->selectRaw('collector_id, COUNT(*) as total')->groupBy('collector_id')->pluck('total', 'collector_id');
        $rows = Collector::listed()
            ->when($report->collector_id, fn (Builder $query, int $id) => $query->whereKey($id))
            ->withCount([
                'loans as open_loans' => fn (Builder $query) => $query->open(),
                'loans as overdue_loans' => fn (Builder $query) => $query->open()->where('status', LoanStatus::Overdue),
            ])
            ->orderBy('lastname')->orderBy('firstname')->get()
            ->map(fn (Collector $collector): array => [
                $collector->id, $collector->listName(), $collector->open_loans, $collector->overdue_loans,
                (int) ($concerns[$collector->id] ?? 0), (int) ($collected[$collector->id]->payments ?? 0),
                (float) ($collected[$collector->id]->total ?? 0),
            ]);

        return [
            'summary' => [
                'Collectors' => $rows->count(), 'Payments Collected' => (int) $rows->sum(5),
                'Concern Reports' => (int) $rows->sum(4), 'Total Collected' => round((float) $rows->sum(6), 2),
            ],
            'columns' => ['ID', 'Collector', 'Open Loans', 'Overdue Loans', 'Concern Reports', 'Payments', 'Collected'],
            'rows' => $rows->all(),
        ];
    }

    /**
     * @return ReportResult
     */
    private function archiveActivity(Report $report): array
    {
        $logs = ActivityLog::with('user')->whereIn('action', ['record archived', 'record restored'])
            ->where('date_time', '>=', $report->date_from)->where('date_time', '<', $report->date_to->addDay())
            ->orderBy('date_time')->orderBy('id')->get();

        return [
            'summary' => [
                'Archived Records' => $logs->where('action', 'record archived')->count(),
                'Restored Records' => $logs->where('action', 'record restored')->count(),
            ],
            'columns' => ['Date & Time', 'User', 'Action', 'Description'],
            'rows' => $logs->map(fn (ActivityLog $log): array => [
                $log->date_time->format('m/d/Y g:i A'), $log->user?->username ?? '—', $log->action, (string) $log->description,
            ])->all(),
        ];
    }

    /**
     * Posted payments of the period that match the filters of the report.
     *
     * @return Builder<Transaction>
     */
    private function payments(Report $report): Builder
    {
        return Transaction::posted()
            ->where('date', '>=', $report->date_from->toDateString())
            ->where('date', '<', $report->date_to->addDay()->toDateString())
            ->when($report->collector_id, fn (Builder $query, int $id) => $query->where('collector_id', $id))
            ->when($report->channel, fn (Builder $query, string $channel) => $query->whereIn('payment_method', match ($channel) {
                'Counter' => PaymentMethod::atCounter(),
                'Collector' => [PaymentMethod::Collector],
                'Online' => [PaymentMethod::Online],
            }))
            ->when($report->loan_status, fn (Builder $query, string $status) => $query
                ->whereHas('loan', fn (Builder $query) => $query->whereIn('status', $this->loanStatuses($status))));
    }

    /**
     * @param  Builder<Loan>  $query
     * @return Builder<Loan>
     */
    private function filterLoans(Builder $query, Report $report): Builder
    {
        return $query
            ->when($report->loan_status, fn (Builder $query, string $status) => $query->whereIn('status', $this->loanStatuses($status)))
            ->when($report->collector_id, fn (Builder $query, int $id) => $query->where('collector_id', $id));
    }

    /**
     * A loan with a payment due today is still an active loan.
     *
     * @return list<LoanStatus>
     */
    private function loanStatuses(string $status): array
    {
        return $status === 'Active' ? [LoanStatus::Active, LoanStatus::Due] : [LoanStatus::from($status)];
    }

    private function statusOf(Borrower $borrower): string
    {
        return match (true) {
            $borrower->isArchived() => 'Archived',
            $borrower->loans->isEmpty() => 'No Loan',
            $borrower->loans->contains('status', LoanStatus::Overdue) => 'Overdue',
            $borrower->loans->every('status', LoanStatus::FullyPaid) => 'Fully Paid',
            default => 'Active',
        };
    }

    /**
     * @param  Collection<int, Transaction>  $payments
     * @return array{Counter: float, Collector: float, Online: float}
     */
    private function channelTotals(Collection $payments): array
    {
        return [
            'Counter' => $this->total($payments->whereIn('payment_method', PaymentMethod::atCounter()), 'amount'),
            'Collector' => $this->total($payments->where('payment_method', PaymentMethod::Collector), 'amount'),
            'Online' => $this->total($payments->where('payment_method', PaymentMethod::Online), 'amount'),
        ];
    }

    /**
     * @param  Collection<int, covariant \Illuminate\Database\Eloquent\Model>  $records
     */
    private function total(Collection $records, string $column): float
    {
        return round((float) $records->sum(fn ($record): float => (float) $record->{$column}), 2);
    }
}
