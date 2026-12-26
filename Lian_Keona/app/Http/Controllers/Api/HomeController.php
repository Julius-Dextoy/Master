<?php

namespace App\Http\Controllers\Api;

use App\Enums\PaymentMethod;
use App\Enums\RequestStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\TransactionResource;
use App\Models\Borrower;
use App\Models\Collector;
use App\Models\Loan;
use App\Models\LoanRequest;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    private const RECENT_PAYMENTS = 5;

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Request $request): array
    {
        $user = $request->user();
        $person = $user->collector ?? $user->borrower;

        return [
            'name' => $person->firstname,
            'status' => $person->status,
            'unreadNotifications' => $user->notifications()->where('channel', 'in-app')->where('status', '!=', 'read')->count(),
            ...($person instanceof Collector ? $this->collector($person) : $this->borrower($person)),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function collector(Collector $collector): array
    {
        return [
            'quota' => number_format((float) Loan::open()->whereBelongsTo($collector)->sum('weekly_fee'), 2, '.', ''),
            'collected' => number_format((float) $collector->transactions()->posted()->sum('amount'), 2, '.', ''),
            'gcashPayments' => Transaction::posted()
                ->whereIn('payment_method', [PaymentMethod::CounterGcash, PaymentMethod::Online])
                ->whereHas('loan', fn (Builder $query) => $query->whereBelongsTo($collector))->count(),
            'loanRequests' => LoanRequest::with('borrower')->whereBelongsTo($collector)
                ->where('status', RequestStatus::Pending)->oldest('id')->get()
                ->map(fn (LoanRequest $loanRequest): array => [
                    'id' => $loanRequest->id, 'borrower' => $loanRequest->borrower->fullName(), 'amount' => $loanRequest->amount,
                ]),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function borrower(Borrower $borrower): array
    {
        $loans = Loan::open()->whereBelongsTo($borrower)->get();
        $lastLoan = $borrower->loans()->latest('id')->first();
        $lastRequest = LoanRequest::whereBelongsTo($borrower)->latest('id')->first();
        $nextLoan = $loans->whereNotNull('due_date')->sortBy('due_date')->first();
        $nextWeek = $nextLoan?->schedules()->where('status', '!=', 'Paid')->orderBy('week_no')->first();

        return [
            'balance' => number_format((float) $loans->sum('balance'), 2, '.', ''),
            'paid' => number_format((float) Transaction::posted()->whereIn('loan_id', $loans->modelKeys())->sum('amount'), 2, '.', ''),
            'nextPayment' => $nextWeek ? [
                'date' => $nextWeek->due_date->toDateString(),
                'amount' => number_format($nextWeek->amount_due - $nextWeek->amount_paid, 2, '.', ''),
            ] : null,
            'termWeeks' => $lastLoan?->term_weeks,
            'lastRequest' => $lastRequest ? [
                'amount' => $lastRequest->amount, 'status' => $lastRequest->status->value, 'remarks' => $lastRequest->remarks,
            ] : null,
            'payments' => TransactionResource::collection(Transaction::posted()->with('loan.borrower', 'receiver', 'collector')
                ->whereHas('loan', fn (Builder $query) => $query->whereBelongsTo($borrower))
                ->latest('date')->latest('id')->limit(self::RECENT_PAYMENTS)->get()),
        ];
    }
}
