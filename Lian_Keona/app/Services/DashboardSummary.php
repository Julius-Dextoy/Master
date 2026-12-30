<?php

namespace App\Services;

use App\Models\Borrower;
use App\Models\Loan;
use App\Models\PaymentSchedule;
use App\Models\Remittance;
use App\Models\Transaction;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

class DashboardSummary
{
    /**
     * @return array<string, int|float>
     */
    public function get(): array
    {
        return [
            'activeBorrowers' => Borrower::active()->count(),
            'activeLoans' => Loan::open()->count(),
            'remainingBalances' => (float) Loan::open()->sum('balance'),
            'outstandingPayments' => $this->outstandingPayments(),
            'collectedToday' => $this->collectedSince(today()),
            'collectedThisWeek' => $this->collectedSince(today()->startOfWeek()),
            'collectedThisMonth' => $this->collectedSince(today()->startOfMonth()),
            'pendingRemittance' => (float) Remittance::where('status', 'Pending')->sum('amount'),
        ];
    }

    /**
     * The figures of the Lending Report, which is opened from the dashboard.
     *
     * @param  list<array{label: string, expected: float, collected: float}>  $weeks
     * @return array<string, int|float>
     */
    public function report(array $weeks): array
    {
        $summary = $this->get();

        return [
            'Total Active Borrowers' => $summary['activeBorrowers'],
            'Total Active Loans' => $summary['activeLoans'],
            'Remaining Balances' => $summary['remainingBalances'],
            'Outstanding Payments' => $summary['outstandingPayments'],
            'Total Collected' => (float) array_sum(array_column($weeks, 'collected')),
            'Pending Remittance' => $summary['pendingRemittance'],
        ];
    }

    /**
     * Expected and collected amounts for each seven-day week of the period.
     *
     * @return list<array{label: string, expected: float, collected: float}>
     */
    public function weekly(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $weeks = [];

        for ($start = $from; $start->lte($to); $start = $start->addWeek()) {
            $end = $start->addWeek()->min($to->addDay());
            $weeks[] = [
                'label' => 'Wk '.(count($weeks) + 1),
                'expected' => (float) PaymentSchedule::query()
                    ->whereHas('loan', fn (Builder $query) => $query->whereNull('archived_at'))
                    ->where('due_date', '>=', $start->toDateString())
                    ->where('due_date', '<', $end->toDateString())
                    ->sum('amount_due'),
                'collected' => (float) Transaction::posted()
                    ->where('date', '>=', $start->toDateString())
                    ->where('date', '<', $end->toDateString())
                    ->sum('amount'),
            ];
        }

        return $weeks;
    }

    private function outstandingPayments(): float
    {
        return (float) PaymentSchedule::query()
            ->whereHas('loan', fn (Builder $query) => $query->open())
            ->where('due_date', '<', today()->toDateString())
            ->selectRaw('COALESCE(SUM(amount_due - amount_paid), 0) as total')
            ->value('total');
    }

    private function collectedSince(CarbonInterface $start): float
    {
        return (float) Transaction::posted()
            ->where('date', '>=', $start->toDateString())
            ->where('date', '<', today()->addDay()->toDateString())
            ->sum('amount');
    }
}
