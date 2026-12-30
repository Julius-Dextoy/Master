<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The amount that a borrower reported by SMS for one day. It is compared with
 * what the collector recorded for the same loan on the same day.
 */
#[Fillable(['loan_id', 'amount', 'payment_date', 'received_at', 'recorded_by'])]
class PaymentConfirmation extends Model
{
    public const STATUSES = ['Matched', 'Mismatch', 'Pending'];

    protected $table = 'tbl_payment_confirmations';

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class);
    }

    public function status(): string
    {
        return match (true) {
            $this->collected === null => 'Pending',
            round((float) $this->collected, 2) === round((float) $this->amount, 2) => 'Matched',
            default => 'Mismatch',
        };
    }

    #[Scope]
    protected function withCollected(Builder $query): void
    {
        $query->select('tbl_payment_confirmations.*')->addSelect([
            'collected' => self::collections()->selectRaw('SUM(amount)'),
            'collected_at' => self::collections()->selectRaw('MAX(created_at)'),
        ]);
    }

    #[Scope]
    protected function havingStatus(Builder $query, string $status): void
    {
        match ($status) {
            'Matched' => $query->where('amount', '=', self::collections()->selectRaw('ROUND(SUM(amount), 2)')),
            'Mismatch' => $query->where('amount', '!=', self::collections()->selectRaw('ROUND(SUM(amount), 2)')),
            default => $query->whereNotExists(self::collections()->selectRaw('1')),
        };
    }

    private static function collections(): Builder
    {
        return Transaction::posted()->whereNotNull('collector_id')
            ->whereColumn('tbl_transactions.loan_id', 'tbl_payment_confirmations.loan_id')
            ->whereColumn('tbl_transactions.date', 'tbl_payment_confirmations.payment_date');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'payment_date' => 'date', 'received_at' => 'datetime', 'collected_at' => 'datetime'];
    }
}
