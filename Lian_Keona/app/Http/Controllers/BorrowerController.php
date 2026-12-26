<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListRequest;
use App\Http\Requests\PersonRequest;
use App\Models\ActivityLog;
use App\Models\Borrower;
use App\Models\Transaction;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;

class BorrowerController extends Controller
{
    private const PER_PAGE = 25;

    public function index(ListRequest $request): View
    {
        return view('borrowers.index', [
            'borrowers' => Borrower::listed()
                ->search($request->validated('search'))
                ->when($request->validated('area'), fn (Builder $query, string $area) => $query->where('municipality', $area))
                ->orderBy('id')->paginate(self::PER_PAGE)->withQueryString(),
        ]);
    }

    public function store(PersonRequest $request): RedirectResponse
    {
        $borrower = Borrower::create($request->validated());
        ActivityLog::record($request->user(), 'borrower added', "Added borrower {$borrower->id}: {$borrower->fullName()}");

        return back()->with('status', "Borrower {$borrower->fullName()} was saved.");
    }

    public function update(PersonRequest $request, Borrower $borrower): RedirectResponse
    {
        $borrower->update($request->validated());
        ActivityLog::record($request->user(), 'borrower updated', "Updated borrower {$borrower->id}: {$borrower->fullName()}");

        return back()->with('status', "Borrower {$borrower->fullName()} was updated.");
    }

    public function show(Borrower $borrower, string $tab = 'documents'): View
    {
        return view('borrowers.show', [
            'borrower' => $borrower,
            'documents' => $borrower->documents()
                ->whereIn('id', $borrower->documents()->selectRaw('MAX(id)')->groupBy('document_type'))
                ->orderBy('id')->get(),
            'loans' => $tab === 'loans' ? $borrower->loans()->listed()->latest('id')->get() : [],
            'payments' => $tab === 'payments' ? $this->payments($borrower) : null,
            'tab' => $tab,
        ]);
    }

    private function payments(Borrower $borrower): LengthAwarePaginator
    {
        return Transaction::with('loan')
            ->whereHas('loan', fn (Builder $query) => $query->whereBelongsTo($borrower))
            ->latest('date')->latest('id')->paginate(self::PER_PAGE);
    }
}
