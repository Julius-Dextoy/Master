<?php

namespace App\Models;

use App\Enums\LoanStatus;
use App\Models\Concerns\Archivable;
use Database\Factories\LoanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['borrower_id', 'collector_id', 'amount', 'interest_rate', 'term_weeks', 'start_date'])]
class Loan extends Model
{
    /** @use HasFactory<LoanFactory> */
    use Archivable, HasFactory;

    protected $table = 'tbl_loans';

    public function number(): string
    {
        return sprintf('LN-%s-%04d', $this->start_date->year, $this->id);
    }

    public function borrower(): BelongsTo
    {
        return $this->belongsTo(Borrower::class);
    }

    public function collector(): BelongsTo
    {
        return $this->belongsTo(Collector::class);
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(PaymentSchedule::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    #[Scope]
    protected function open(Builder $query): void
    {
        $query->whereNull('archived_at')
            ->whereIn('status', [LoanStatus::Active, LoanStatus::Due, LoanStatus::Overdue]);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'interest_rate' => 'decimal:2',
            'weekly_fee' => 'decimal:2',
            'balance' => 'decimal:2',
            'due_date' => 'date',
            'start_date' => 'date',
            'archived_at' => 'datetime',
            'status' => LoanStatus::class,
        ];
    }
}
