<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Remittance;
use App\Services\RemittanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RemittanceController extends Controller
{
    private const LATEST = 25;

    public function index(Request $request, RemittanceService $remittances): JsonResponse
    {
        $collector = $request->user()->collector;

        return response()->json([
            'unremitted' => number_format(max($remittances->unremitted($collector), 0), 2, '.', ''),
            'data' => $collector->remittances()->latest('id')->limit(self::LATEST)->get()->map(fn (Remittance $remittance): array => [
                'id' => $remittance->id,
                'date' => $remittance->remittance_date->toDateString(),
                'amount' => $remittance->amount,
                'status' => $remittance->status,
                'remarks' => $remittance->remarks,
            ]),
        ]);
    }

    public function store(Request $request, RemittanceService $remittances): JsonResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999'],
            'remarks' => ['nullable', 'string', 'max:250'],
            'submission_key' => ['required', 'uuid'],
        ]);
        $remittance = $remittances->submit($request->user()->collector, $data, $request->user());

        return response()->json(['id' => $remittance->id, 'status' => $remittance->status], $remittance->wasRecentlyCreated ? 201 : 200);
    }
}
