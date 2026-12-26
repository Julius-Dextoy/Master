<?php

namespace App\Models;

use App\Models\Concerns\Archivable;
use App\Models\Concerns\HasPersonDetails;
use Database\Factories\BorrowerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'firstname', 'middlename', 'lastname', 'municipality', 'barangay', 'purok',
    'gender', 'birthdate', 'contact_no', 'email', 'status',
])]
class Borrower extends Model
{
    /** @use HasFactory<BorrowerFactory> */
    use Archivable, HasFactory, HasPersonDetails;

    protected $table = 'tbl_borrower';

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(BorrowerDocument::class);
    }

    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('status', 'Active')->whereNull('archived_at');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['birthdate' => 'date', 'archived_at' => 'datetime'];
    }
}
