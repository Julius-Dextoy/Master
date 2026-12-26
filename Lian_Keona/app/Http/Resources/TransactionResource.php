<?php

namespace App\Http\Resources;

use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Transaction
 */
class TransactionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->reference_no,
            'loanId' => $this->loan_id,
            'loan' => $this->loan->number(),
            'borrower' => $this->loan->borrower->fullName(),
            'date' => $this->date->toDateString(),
            'amount' => $this->amount,
            'by' => $this->recordedBy(),
            'method' => $this->payment_method->label(),
            'status' => ucfirst($this->status),
        ];
    }
}
