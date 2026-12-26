<?php

namespace App\Models;

use App\Models\Concerns\Archivable;
use App\Models\Concerns\HasPersonDetails;
use Database\Factories\CollectorFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'firstname', 'middlename', 'lastname', 'municipality', 'barangay', 'purok',
    'gender', 'birthdate', 'contact_no', 'email', 'status',
])]
class Collector extends Model
{
    /** @use HasFactory<CollectorFactory> */
    use Archivable, HasFactory, HasPersonDetails;

    protected $table = 'tbl_collector';

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function remittances(): HasMany
    {
        return $this->hasMany(Remittance::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['birthdate' => 'date', 'archived_at' => 'datetime'];
    }
}
