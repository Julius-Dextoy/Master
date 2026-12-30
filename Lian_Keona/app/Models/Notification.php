<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'borrower_id', 'loan_id', 'contact_no', 'gateway_id', 'type', 'channel', 'message', 'due_date', 'status', 'sent_at'])]
class Notification extends Model
{
    public const LABELS = ['due-date' => 'Due Soon', 'overdue' => 'Overdue', 'concern' => 'Concern', 'payment' => 'Paid', 'user' => 'New User', 'approval' => 'Loan Approved', 'message' => 'Message'];

    protected $table = 'tbl_notifications';

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class);
    }

    public function borrower(): BelongsTo
    {
        return $this->belongsTo(Borrower::class);
    }

    public function isUnread(): bool
    {
        return $this->status !== 'read';
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['due_date' => 'date', 'sent_at' => 'datetime'];
    }
}
