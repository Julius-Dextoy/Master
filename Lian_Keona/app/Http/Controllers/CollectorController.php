<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListRequest;
use App\Http\Requests\PersonRequest;
use App\Models\ActivityLog;
use App\Models\Collector;
use App\Models\Loan;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CollectorController extends Controller
{
    private const PER_PAGE = 25;

    public function index(ListRequest $request): View
    {
        return view('collectors.index', [
            'collectors' => Collector::listed()
                ->search($request->validated('search'))
                ->when($request->validated('area'), fn (Builder $query, string $area) => $query->where('municipality', $area))
                ->orderBy('id')->paginate(self::PER_PAGE)->withQueryString(),
        ]);
    }

    public function store(PersonRequest $request): RedirectResponse
    {
        $collector = Collector::create($request->validated());
        ActivityLog::record($request->user(), 'collector added', "Added collector {$collector->id}: {$collector->fullName()}");

        return back()->with('status', "Collector {$collector->fullName()} was saved.");
    }

    public function update(PersonRequest $request, Collector $collector): RedirectResponse
    {
        $collector->update($request->validated());
        ActivityLog::record($request->user(), 'collector updated', "Updated collector {$collector->id}: {$collector->fullName()}");

        return back()->with('status', "Collector {$collector->fullName()} was updated.");
    }

    /**
     * Moves every open loan of the collector to another collector (FR-029).
     */
    public function assign(Request $request, Collector $collector): RedirectResponse
    {
        $data = $request->validate([
            'collector_id' => ['required', 'integer', Rule::notIn([$collector->id]), Rule::exists(Collector::class, 'id')->whereNull('archived_at')],
        ]);
        $newCollector = Collector::findOrFail($data['collector_id']);

        $count = DB::transaction(function () use ($request, $collector, $newCollector): int {
            $count = Loan::open()->whereBelongsTo($collector)->update(['collector_id' => $newCollector->id]);
            ActivityLog::record($request->user(), 'collector changed', "Moved {$count} loans from {$collector->fullName()} to {$newCollector->fullName()}");

            return $count;
        });

        return redirect()->route('loans.collector', $newCollector)
            ->with('status', "{$count} open loans were moved to {$newCollector->fullName()}.");
    }
}
