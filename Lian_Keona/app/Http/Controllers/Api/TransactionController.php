<?php

namespace App\Http\Controllers\Api;

use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\CollectorPaymentRequest;
use App\Http\Requests\ListRequest;
use App\Http\Resources\TransactionResource;
use App\Models\Transaction;
use App\Services\LoanService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TransactionController extends Controller
{
    private const PER_PAGE = 25;

    public function index(ListRequest $request): AnonymousResourceCollection
    {
        $user = $request->user();
        $isCollector = $user->role->mobileType() === 'collector';

        return TransactionResource::collection(Transaction::with('loan.borrower', 'receiver', 'collector')
            ->where(fn (Builder $query) => $isCollector
                ? $query->whereBelongsTo($user->collector)->orWhereHas('loan', fn (Builder $query) => $query->whereBelongsTo($user->collector))
                : $query->whereHas('loan', fn (Builder $query) => $query->whereBelongsTo($user->borrower)))
            ->when($request->since(), fn (Builder $query, $since) => $query->where('date', '>=', $since->toDateString()))
            ->latest('date')->latest('id')->paginate(self::PER_PAGE));
    }

    public function store(CollectorPaymentRequest $request, LoanService $loans): JsonResponse
    {
        $transaction = $loans->recordPayment($request->integer('loan_id'), [
            ...$request->safe()->only(['amount', 'submission_key']),
            'date' => today()->toDateString(),
            'payment_method' => PaymentMethod::Collector->value,
        ], $request->user(), $request->user()->collector);

        return response()->json([
            'reference' => $transaction->reference_no,
            'balance' => $transaction->loan->balance,
        ], $transaction->wasRecentlyCreated ? 201 : 200);
    }
}
