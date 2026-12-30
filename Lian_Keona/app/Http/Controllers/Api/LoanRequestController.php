<?php

namespace App\Http\Controllers\Api;

use App\Enums\RequestStatus;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\LoanRequest;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class LoanRequestController extends Controller
{
    /**
     * The interest rate comes from the last loan or the system settings, never from the app.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:100', 'max:9999999'],
            'term_weeks' => ['required', 'integer', 'min:1', 'max:52'],
        ]);
        $borrower = $request->user()->borrower;

        if (LoanRequest::whereBelongsTo($borrower)->where('status', RequestStatus::Pending)->exists()) {
            throw ValidationException::withMessages(['amount' => 'You already have a loan request that is waiting for review.']);
        }

        $lastLoan = $borrower->loans()->latest('id')->first();

        if ($lastLoan !== null && $lastLoan->renewal_count >= (int) Setting::read('max_renewals')) {
            throw ValidationException::withMessages(['amount' => 'You have reached the maximum number of renewals. Please visit the office.']);
        }

        $loanRequest = new LoanRequest([
            ...$data,
            'borrower_id' => $borrower->id,
            'loan_id' => $lastLoan?->id,
            'collector_id' => $lastLoan?->collector_id,
            'interest_rate' => $lastLoan->interest_rate ?? Setting::read('interest_rate'),
            'renewal_count' => $lastLoan ? $lastLoan->renewal_count + 1 : 0,
        ]);
        $loanRequest->forceFill(['user_id' => $request->user()->id])->save();
        ActivityLog::record($request->user(), 'loan requested', "Submitted loan request {$loanRequest->id} in the mobile app");

        return response()->json(['id' => $loanRequest->id, 'status' => RequestStatus::Pending->value], 201);
    }
}
