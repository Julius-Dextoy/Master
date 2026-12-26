<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'action', 'description', 'date_time'])]
class ActivityLog extends Model
{
    protected $table = 'tbl_logs';

    public static function record(User $user, string $action, ?string $description = null): self
    {
        return self::create([
            'user_id' => $user->id,
            'action' => $action,
            'description' => $description,
            'date_time' => now(),
        ]);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['date_time' => 'datetime'];
    }
}
