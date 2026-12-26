<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['remittance_date', 'amount', 'remarks'])]
class Remittance extends Model
{
    protected $table = 'tbl_remittances';

    public function collector(): BelongsTo
    {
        return $this->belongsTo(Collector::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['remittance_date' => 'date', 'amount' => 'decimal:2', 'verified_at' => 'datetime'];
    }
}
