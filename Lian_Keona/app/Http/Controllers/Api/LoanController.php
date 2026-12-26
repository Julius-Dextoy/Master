<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\LoanResource;
use App\Models\Loan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class LoanController extends Controller
{
    /**
     * Open loans of the borrowers assigned to the collector (FR-014, FR-026).
     */
    public function assigned(Request $request): AnonymousResourceCollection
    {
        $nextWeek = today()->startOfWeek()->addWeek()->toDateString();
        $loans = Loan::open()->with('borrower')->whereBelongsTo($request->user()->collector)
            ->withExists(['schedules as has_unpaid_week' => fn (Builder $query) => $query->where('status', '!=', 'Paid')->where('due_date', '<', $nextWeek)])
            ->orderBy('id')->get();

        return LoanResource::collection($loans)->additional(['today' => today()->toDateString()]);
    }

    /**
     * The borrower's own loans, open loans first (FR-068, FR-070).
     */
    public function own(Request $request): AnonymousResourceCollection
    {
        $loans = Loan::listed()->whereBelongsTo($request->user()->borrower)
            ->with(['schedules' => fn ($query) => $query->orderBy('week_no')])->latest('id')->get()
            ->sortBy(fn (Loan $loan): bool => (float) $loan->balance === 0.0)->values();

        return LoanResource::collection($loans)->additional(['today' => today()->toDateString()]);
    }
}
