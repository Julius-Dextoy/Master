<?php

namespace App\Http\Controllers;

use App\Models\Remittance;
use App\Models\Transaction;
use App\Services\RemittanceService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RemittanceController extends Controller
{
    private const PER_PAGE = 25;

    public const STATUSES = ['Pending', 'Verified', 'Rejected'];

    /**
     * Each remittance is compared with the collections of its collector that no other remittance covers (FR-031).
     */
    public function index(Request $request): View
    {
        $status = $request->validate(['status' => ['nullable', Rule::in(self::STATUSES)]])['status'] ?? null;

        return view('loans.remittances', [
            'remittances' => Remittance::with('collector', 'verifier')
                ->select('tbl_remittances.*')
                ->addSelect([
                    'collected' => Transaction::posted()->selectRaw('COALESCE(SUM(amount), 0)')
                        ->whereColumn('tbl_transactions.collector_id', 'tbl_remittances.collector_id'),
                    'remitted' => Remittance::from('tbl_remittances as others')->selectRaw('COALESCE(SUM(amount), 0)')
                        ->whereColumn('others.collector_id', 'tbl_remittances.collector_id')
                        ->whereColumn('others.id', '!=', 'tbl_remittances.id')
                        ->where('others.status', '!=', 'Rejected'),
                ])
                ->when($status, fn ($query) => $query->where('status', $status))
                ->latest('remittance_date')->latest('id')->paginate(self::PER_PAGE)->withQueryString(),
        ]);
    }

    public function verify(Request $request, Remittance $remittance, RemittanceService $remittances): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['Verified', 'Rejected'])],
            'remarks' => ['nullable', 'required_if:status,Rejected', 'string', 'max:250'],
        ]);
        $remittances->review($remittance, $data['status'], $data['remarks'] ?? null, $request->user());

        return back()->with('status', "The remittance of {$remittance->collector->fullName()} was ".strtolower($data['status']).'.');
    }
}
