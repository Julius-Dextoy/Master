<?php

namespace App\Models;

use Database\Factories\PaymentScheduleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['week_no', 'due_date', 'amount_due'])]
class PaymentSchedule extends Model
{
    /** @use HasFactory<PaymentScheduleFactory> */
    use HasFactory;

    protected $table = 'tbl_payment_schedules';

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['due_date' => 'date', 'amount_due' => 'decimal:2', 'amount_paid' => 'decimal:2'];
    }
}
