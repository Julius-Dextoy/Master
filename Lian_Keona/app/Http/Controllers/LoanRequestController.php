<?php

namespace App\Http\Controllers;

use App\Enums\RequestStatus;
use App\Http\Requests\ListRequest;
use App\Http\Requests\ReviewLoanRequestRequest;
use App\Http\Requests\StoreLoanRequestRequest;
use App\Models\ActivityLog;
use App\Models\Borrower;
use App\Models\Collector;
use App\Models\LoanRequest;
use App\Services\LoanService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;

class LoanRequestController extends Controller
{
    private const PER_PAGE = 25;

    public function index(ListRequest $request): View
    {
        return view('loans.requests', [
            'requests' => LoanRequest::with('borrower')
                ->where('status', RequestStatus::Pending)
                ->whereHas('borrower', fn (Builder $query) => $query->listed()->search($request->validated('search')))
                ->when($request->since(), fn (Builder $query, $since) => $query->where('created_at', '>=', $since))
                ->oldest('id')->paginate(self::PER_PAGE)->withQueryString(),
            'borrowerOptions' => Borrower::active()->options(),
            'collectorOptions' => Collector::listed()->options(),
        ]);
    }

    public function store(StoreLoanRequestRequest $request): RedirectResponse
    {
        $loanRequest = new LoanRequest($request->validated());
        $loanRequest->forceFill(['user_id' => $request->user()->id])->save();
        ActivityLog::record($request->user(), 'loan requested', "Recorded loan request {$loanRequest->id} for {$loanRequest->borrower->fullName()}");

        return redirect()->route('loans.requests')->with('status', 'The loan application was saved and is ready for review.');
    }

    public function update(ReviewLoanRequestRequest $request, LoanRequest $loanRequest, LoanService $loans): RedirectResponse
    {
        $data = $request->validated();

        if ($data['decision'] === 'reject') {
            $loans->reject($loanRequest, $data['remarks'], $request->user());

            return back()->with('status', 'The loan request was declined.');
        }

        $loan = $loans->approve($loanRequest, (int) $data['collector_id'], $data['start_date'], $request->user());

        return redirect()->route('loans.collector', $loan->collector_id)
            ->with('status', "{$loan->number()} was created with its payment schedule.");
    }
}
