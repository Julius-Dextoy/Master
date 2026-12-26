<?php

namespace App\Models;

use App\Enums\RequestStatus;
use Database\Factories\LoanRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['loan_id', 'borrower_id', 'collector_id', 'amount', 'interest_rate', 'term_weeks', 'start_date', 'renewal_count'])]
class LoanRequest extends Model
{
    /** @use HasFactory<LoanRequestFactory> */
    use HasFactory;

    protected $table = 'tbl_loan_request';

    public function borrower(): BelongsTo
    {
        return $this->belongsTo(Borrower::class);
    }

    public function collector(): BelongsTo
    {
        return $this->belongsTo(Collector::class);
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
            'start_date' => 'date',
            'status' => RequestStatus::class,
        ];
    }
}
