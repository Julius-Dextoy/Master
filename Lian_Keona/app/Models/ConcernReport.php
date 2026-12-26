<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['loan_id', 'concern_type', 'remarks'])]
class ConcernReport extends Model
{
    public const TYPES = ['Unable to Pay', 'Missed Due Date'];

    protected $table = 'tbl_concern_reports';

    protected $attributes = ['status' => 'Pending'];

    public function number(): string
    {
        return sprintf('CR-%04d', $this->id);
    }

    public function collector(): BelongsTo
    {
        return $this->belongsTo(Collector::class);
    }

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }
}
