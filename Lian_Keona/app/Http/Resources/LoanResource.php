<?php

namespace App\Http\Resources;

use App\Models\Loan;
use App\Models\PaymentSchedule;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Loan
 */
class LoanResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number(),
            'borrower' => $this->whenLoaded('borrower', fn (): string => $this->borrower->fullName()),
            'amount' => $this->amount,
            'interestRate' => $this->interest_rate,
            'termWeeks' => $this->term_weeks,
            'weeklyFee' => $this->weekly_fee,
            'balance' => $this->balance,
            'dueDate' => $this->due_date?->toDateString(),
            'status' => $this->status->value,
            'isPaidThisWeek' => $this->whenHas('has_unpaid_week', fn ($hasUnpaidWeek): bool => ! $hasUnpaidWeek),
            'schedules' => $this->whenLoaded('schedules', fn () => $this->schedules->map(fn (PaymentSchedule $schedule): array => [
                'date' => $schedule->due_date->toDateString(),
                'isPaid' => $schedule->status === 'Paid',
            ])),
        ];
    }
}
