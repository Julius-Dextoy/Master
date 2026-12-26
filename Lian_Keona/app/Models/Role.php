<?php

namespace App\Models;

use App\Enums\Module;
use Database\Factories\RoleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'description', 'views'])]
class Role extends Model
{
    /** @use HasFactory<RoleFactory> */
    use HasFactory;

    protected $table = 'tbl_roles';

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function isMobile(): bool
    {
        return in_array(Module::Home->value, $this->views, true);
    }

    /**
     * The app that the role opens. Only the Collector app lists assigned borrowers.
     */
    public function mobileType(): ?string
    {
        if (! $this->isMobile()) {
            return null;
        }

        return in_array(Module::Borrowers->value, $this->views, true) ? 'collector' : 'borrower';
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['views' => 'array'];
    }
}
