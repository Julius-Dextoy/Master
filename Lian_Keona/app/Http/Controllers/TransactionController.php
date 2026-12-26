<?php

namespace App\Http\Controllers;

use App\Http\Requests\CounterPaymentRequest;
use App\Http\Requests\ListRequest;
use App\Models\Loan;
use App\Models\PaymentSchedule;
use App\Models\Transaction;
use App\Services\LoanService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class TransactionController extends Controller
{
    private const PER_PAGE = 25;

    private const RECENT_PAYMENTS = 5;

    public function index(ListRequest $request, string $tab = 'record'): View
    {
        return view('transactions.index', [
            'loans' => $tab === 'record' ? $this->payableLoans() : collect(),
            'payments' => match ($tab) {
                'record' => $this->payments()->atCounter()->limit(self::RECENT_PAYMENTS)->get(),
                'history' => $this->history($request->validated('search')),
                default => collect(),
            },
            'dailyCash' => $tab === 'daily-cash' ? $this->dailyCash() : null,
            'tab' => $tab,
        ]);
    }

    public function store(CounterPaymentRequest $request, LoanService $loans): RedirectResponse
    {
        $data = $request->validated();
        $path = $request->file('receipt')?->store('payment-receipts', 'local');
        abort_if($path === false, 500, 'The receipt could not be stored.');

        try {
            $transaction = $loans->recordPayment((int) $data['loan_id'], [
                ...$request->safe()->only(['amount', 'date', 'payment_method', 'remarks', 'submission_key']),
                'receipt_file' => $path,
            ], $request->user());
        } catch (Throwable $exception) {
            $this->discard($path);

            throw $exception;
        }

        if (! $transaction->wasRecentlyCreated) {
            $this->discard($path);

            return redirect()->route('transactions.index')
                ->with('status', "This form was already saved as {$transaction->reference_no}. No second payment was recorded.");
        }

        $response = $request->boolean('print')
            ? redirect()->route('transactions.receipt', $transaction)
            : redirect()->route('transactions.index');

        return $response->with('status', "Payment {$transaction->reference_no} was recorded.");
    }

    public function receipt(Transaction $transaction): View
    {
        return view('transactions.receipt', ['payment' => $transaction->load('loan.borrower', 'receiver', 'collector')]);
    }

    public function attachment(Transaction $transaction): StreamedResponse
    {
        abort_if($transaction->receipt_file === null || Storage::disk('local')->missing($transaction->receipt_file), 404);

        return Storage::disk('local')->response($transaction->receipt_file, null, ['X-Content-Type-Options' => 'nosniff']);
    }

    private function discard(?string $path): void
    {
        if ($path !== null) {
            Storage::disk('local')->delete($path);
        }
    }

    /**
     * Open loans with the unpaid weeks that the payment summary is computed from.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function payableLoans(): Collection
    {
        return Loan::open()
            ->with(['borrower', 'schedules' => fn ($query) => $query->where('status', '!=', 'Paid')->orderBy('week_no')])
            ->orderBy('id')->get()
            ->map(fn (Loan $loan): array => [
                'id' => $loan->id,
                'number' => $loan->number(),
                'borrowerId' => $loan->borrower_id,
                'borrower' => $loan->borrower->listName(),
                'amount' => (float) $loan->amount,
                'balance' => (float) $loan->balance,
                'weeklyFee' => (float) $loan->weekly_fee,
                'status' => $loan->status->value,
                'unpaid' => $loan->schedules->map(fn (PaymentSchedule $schedule): array => [
                    'week' => $schedule->week_no,
                    'due' => $schedule->due_date->toDateString(),
                    'remaining' => round($schedule->amount_due - $schedule->amount_paid, 2),
                ]),
            ]);
    }

    private function payments(): Builder
    {
        return Transaction::with('loan.borrower', 'receiver', 'collector')->latest('date')->latest('id');
    }

    private function history(?string $search): LengthAwarePaginator
    {
        return $this->payments()
            ->when($search, fn (Builder $query) => $query->where(function (Builder $query) use ($search): void {
                $query->where('reference_no', $search)
                    ->orWhereHas('loan.borrower', fn (Builder $query) => $query->search($search));

                if (preg_match('/^LN-\d{4}-0*(\d+)$/i', $search, $matches)) {
                    $query->orWhere('loan_id', $matches[1]);
                }
            }))
            ->paginate(self::PER_PAGE)->withQueryString();
    }

    private function dailyCash(): LengthAwarePaginator
    {
        return Transaction::posted()->atCounter()->with('receiver')
            ->selectRaw('date, received_by, COUNT(*) as payments, SUM(amount) as total')
            ->groupBy('date', 'received_by')->orderByDesc('date')->paginate(self::PER_PAGE);
    }
}
