<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use Database\Factories\TransactionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['loan_id', 'amount', 'date', 'payment_method', 'receipt_file', 'remarks', 'submission_key'])]
class Transaction extends Model
{
    /** @use HasFactory<TransactionFactory> */
    use HasFactory;

    protected $table = 'tbl_transactions';

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class);
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function collector(): BelongsTo
    {
        return $this->belongsTo(Collector::class);
    }

    public function recordedBy(): string
    {
        return $this->receiver?->username ?? $this->collector?->fullName() ?? '—';
    }

    #[Scope]
    protected function atCounter(Builder $query): void
    {
        $query->whereIn('payment_method', PaymentMethod::atCounter());
    }

    #[Scope]
    protected function posted(Builder $query): void
    {
        $query->where('status', 'posted');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'date' => 'date', 'voided_at' => 'datetime', 'payment_method' => PaymentMethod::class];
    }
}
