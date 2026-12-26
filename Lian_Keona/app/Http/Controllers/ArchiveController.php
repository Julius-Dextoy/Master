<?php

namespace App\Http\Controllers;

use App\Http\Requests\ArchiveRequest;
use App\Http\Requests\ListRequest;
use App\Models\ActivityLog;
use App\Models\Borrower;
use App\Models\Collector;
use App\Models\Loan;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ArchiveController extends Controller
{
    private const PER_PAGE = 25;

    private const TYPES = ['borrowers' => Borrower::class, 'collectors' => Collector::class, 'loans' => Loan::class];

    public function index(ListRequest $request, string $tab = 'borrowers'): View
    {
        $search = $request->validated('search');

        return view('archive.index', [
            'records' => self::TYPES[$tab]::archived()
                ->with($tab === 'loans' ? ['archiver', 'borrower'] : ['archiver'])
                ->when($search, fn (Builder $query) => $tab === 'loans'
                    ? $query->whereHas('borrower', fn (Builder $query) => $query->search($search))
                    : $query->search($search))
                ->when($request->since(), fn (Builder $query, $since) => $query->where('archived_at', '>=', $since))
                ->latest('archived_at')->paginate(self::PER_PAGE)->withQueryString(),
            'tab' => $tab,
        ]);
    }

    public function store(ArchiveRequest $request, string $type, int $id): RedirectResponse
    {
        $data = $request->validated();
        $name = DB::transaction(function () use ($request, $data, $type, $id): string {
            $record = self::TYPES[$type]::listed()->lockForUpdate()->findOrFail($id);

            if (! $record instanceof Loan && $record->loans()->open()->exists()) {
                throw ValidationException::withMessages(['archive' => "{$record->fullName()} still has open loans. Settle, reassign, or archive the loans first."]);
            }

            $record->archive($request->user(), $data['reason']);
            $remarks = isset($data['remarks']) ? " ({$data['remarks']})" : '';
            ActivityLog::record($request->user(), 'record archived', "Archived {$this->describe($record)}: {$data['reason']}{$remarks}");

            return $this->describe($record);
        });

        return redirect()->back()->with('status', ucfirst($name).' was moved to the Archive.');
    }

    public function restore(Request $request, string $type, int $id): RedirectResponse
    {
        $name = DB::transaction(function () use ($request, $type, $id): string {
            $record = self::TYPES[$type]::archived()->lockForUpdate()->findOrFail($id);

            if ($record instanceof Loan && ($record->borrower->isArchived() || $record->collector?->isArchived())) {
                throw ValidationException::withMessages(['archive' => 'Restore the borrower and the collector of this loan first.']);
            }

            $record->restoreFromArchive();
            ActivityLog::record($request->user(), 'record restored', "Restored {$this->describe($record)}");

            return $this->describe($record);
        });

        return back()->with('status', ucfirst($name).' was restored to the active list.');
    }

    private function describe(Model $record): string
    {
        return $record instanceof Loan
            ? "loan {$record->number()}"
            : strtolower(class_basename($record))." {$record->id}, {$record->fullName()}";
    }
}
