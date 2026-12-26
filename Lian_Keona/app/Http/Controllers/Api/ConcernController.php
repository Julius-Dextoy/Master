<?php

namespace App\Http\Controllers\Api;

use App\Enums\Module;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\ConcernReport;
use App\Models\Loan;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ConcernController extends Controller
{
    public function store(Request $request, NotificationService $notifications): JsonResponse
    {
        $data = $request->validate([
            'loan_id' => ['required', 'integer'],
            'concern_type' => ['required', Rule::in(ConcernReport::TYPES)],
            'remarks' => ['required', 'string', 'max:250'],
        ]);
        $collector = $request->user()->collector;
        $loan = Loan::open()->with('borrower')->whereBelongsTo($collector)->find($data['loan_id'])
            ?? throw ValidationException::withMessages(['loan_id' => 'This loan is not assigned to you.']);

        $concern = DB::transaction(function () use ($request, $notifications, $collector, $loan, $data): ConcernReport {
            $concern = new ConcernReport($data);
            $concern->collector()->associate($collector)->save();
            $notifications->sendToStaff(Module::Concerns, $loan, 'concern', "{$collector->fullName()} reported a concern for {$loan->borrower->fullName()}: {$data['concern_type']}.");
            ActivityLog::record($request->user(), 'concern reported', "Submitted {$concern->number()} for {$loan->number()}");

            return $concern;
        });

        return response()->json(['id' => $concern->number(), 'status' => $concern->status], 201);
    }
}
