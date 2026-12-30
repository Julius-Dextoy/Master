<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['remittance_date', 'amount', 'remarks', 'submission_key'])]
class Remittance extends Model
{
    protected $table = 'tbl_remittances';

    public function collector(): BelongsTo
    {
        return $this->belongsTo(Collector::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['remittance_date' => 'date', 'amount' => 'decimal:2', 'verified_at' => 'datetime'];
    }
}
