<?php

namespace App\Http\Controllers;

use App\Enums\LoanStatus;
use App\Enums\RequestStatus;
use App\Http\Requests\ListRequest;
use App\Http\Requests\UpdateLoanRequest;
use App\Models\ActivityLog;
use App\Models\Borrower;
use App\Models\Collector;
use App\Models\Loan;
use App\Models\LoanRequest;
use App\Models\Remittance;
use App\Models\Setting;
use App\Services\LoanService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class LoanController extends Controller
{
    private const PER_PAGE = 25;

    public function index(ListRequest $request): View
    {
        return view('loans.index', [
            'collectors' => Collector::listed()
                ->search($request->validated('search'))
                ->when($request->validated('area'), fn (Builder $query, string $area) => $query->where('municipality', $area))
                ->withSum(['loans as total_amount' => fn (Builder $query) => $query->open()], 'amount')
                ->addSelect(['borrowers_count' => Loan::open()->selectRaw('COUNT(DISTINCT borrower_id)')->whereColumn('collector_id', 'tbl_collector.id')])
                ->withSum(['transactions as collected_amount' => fn (Builder $query) => $query->posted()], 'amount')
                ->orderBy('id')->paginate(self::PER_PAGE)->withQueryString(),
            'pendingCount' => LoanRequest::where('status', RequestStatus::Pending)->count(),
            'pendingRemittances' => Remittance::where('status', 'Pending')->count(),
            ...$this->formOptions(),
        ]);
    }

    public function collector(ListRequest $request, Collector $collector): View
    {
        $openLoans = Loan::open()->whereBelongsTo($collector);

        return view('loans.collector', [
            'collector' => $collector,
            'borrowersCount' => (clone $openLoans)->distinct()->count('borrower_id'),
            'weeklyQuota' => (float) (clone $openLoans)->sum('weekly_fee'),
            'loans' => Loan::listed()->whereBelongsTo($collector)->with('borrower')
                ->when($request->validated('status'), fn (Builder $query, string $status) => $query->where('status', $status))
                ->when($request->validated('search'), fn (Builder $query, string $search) => $query->whereHas('borrower', fn (Builder $query) => $query->search($search)))
                ->orderBy('id')->paginate(self::PER_PAGE)->withQueryString(),
            ...$this->formOptions(),
        ]);
    }

    public function update(UpdateLoanRequest $request, Loan $loan, LoanService $loans): RedirectResponse
    {
        $this->ensureOpen($loan);
        $loans->update($loan, $request->validated(), $request->user());

        return back()->with('status', "{$loan->number()} was updated.");
    }

    /**
     * Files a renewal request for a fully paid loan (FR-025).
     */
    public function reloan(Request $request, Loan $loan): RedirectResponse
    {
        if ($loan->status !== LoanStatus::FullyPaid) {
            throw ValidationException::withMessages(['loan' => 'Only a fully paid loan can be renewed.']);
        }

        $maxRenewals = (int) Setting::read('max_renewals');

        if ($loan->renewal_count >= $maxRenewals) {
            throw ValidationException::withMessages(['loan' => "This loan has reached the maximum of {$maxRenewals} renewals."]);
        }

        if (LoanRequest::where('loan_id', $loan->id)->where('status', RequestStatus::Pending)->exists()) {
            throw ValidationException::withMessages(['loan' => 'A renewal request for this loan is already pending.']);
        }

        $loanRequest = new LoanRequest([
            ...$loan->only(['borrower_id', 'collector_id', 'amount', 'interest_rate', 'term_weeks']),
            'loan_id' => $loan->id,
            'start_date' => today(),
            'renewal_count' => $loan->renewal_count + 1,
        ]);
        $loanRequest->forceFill(['user_id' => $request->user()->id])->save();
        ActivityLog::record($request->user(), 'reloan requested', "Requested a renewal of {$loan->number()}");

        return redirect()->route('loans.requests')->with('status', "The renewal of {$loan->number()} is ready for review.");
    }

    private function ensureOpen(Loan $loan): void
    {
        if ($loan->status === LoanStatus::FullyPaid) {
            throw ValidationException::withMessages(['loan' => 'A fully paid loan can no longer be changed.']);
        }
    }

    /**
     * @return array{borrowerOptions: array<int, string>, collectorOptions: array<int, string>}
     */
    private function formOptions(): array
    {
        return ['borrowerOptions' => Borrower::active()->options(), 'collectorOptions' => Collector::listed()->options()];
    }
}
