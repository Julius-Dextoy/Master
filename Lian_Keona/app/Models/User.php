<?php

namespace App\Models;

use App\Enums\Module;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;
use Laravel\Sanctum\PersonalAccessToken;

#[Fillable(['username', 'password', 'role_id', 'status'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory;

    public const PERMISSIONS_SESSION_KEY = 'permissions';

    protected $table = 'tbl_user';

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function borrower(): HasOne
    {
        return $this->hasOne(Borrower::class);
    }

    public function collector(): HasOne
    {
        return $this->hasOne(Collector::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    public function displayName(): string
    {
        return ($this->collector ?? $this->borrower)?->fullName() ?? $this->username;
    }

    public function isActive(): bool
    {
        return $this->status === 'Active';
    }

    /**
     * Permissions are captured at login, so role changes apply on the next login (FR-074).
     */
    public function canAccess(Module $module): bool
    {
        $token = $this->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            return $token->can($module->value);
        }

        return in_array($module->value, session(self::PERMISSIONS_SESSION_KEY, $this->role->views), true);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['password' => 'hashed'];
    }
}
