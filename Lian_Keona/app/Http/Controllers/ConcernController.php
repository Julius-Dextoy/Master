<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListRequest;
use App\Models\ActivityLog;
use App\Models\Collector;
use App\Models\ConcernReport;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ConcernController extends Controller
{
    private const PER_PAGE = 25;

    public function index(ListRequest $request): View
    {
        $collectors = Collector::whereIn('id', ConcernReport::select('collector_id'))->get()
            ->mapWithKeys(fn (Collector $collector): array => [$collector->id => "{$collector->fullName()} ({$collector->id})"]);

        return view('concerns.index', [
            'concerns' => ConcernReport::with('collector', 'loan.borrower')
                ->when($request->validated('status'), fn (Builder $query, string $status) => $query->where('status', $status))
                ->when($request->validated('collector'), fn (Builder $query, string $name) => $query->where('collector_id', $collectors->search($name) ?: 0))
                ->when($request->validated('search'), fn (Builder $query, string $search) => $query->whereHas('loan.borrower', fn (Builder $query) => $query->search($search)))
                ->latest('id')->paginate(self::PER_PAGE)->withQueryString(),
            'collectorNames' => $collectors->values()->all(),
        ]);
    }

    public function update(Request $request, ConcernReport $concern): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['Pending', 'Reviewed', 'Resolved'])],
            'notes' => ['nullable', 'string', 'max:250'],
        ]);
        $concern->forceFill([
            'status' => $data['status'],
            'admin_notes' => $data['notes'] ?? $concern->admin_notes,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ])->save();
        ActivityLog::record($request->user(), 'concern updated', "Marked {$concern->number()} as {$data['status']}");

        return back()->with('status', "{$concern->number()} was marked as {$data['status']}.");
    }
}
