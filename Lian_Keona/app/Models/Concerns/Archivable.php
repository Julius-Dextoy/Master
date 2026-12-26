<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Records are archived instead of deleted (FR-046).
 */
trait Archivable
{
    public function archiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'archived_by');
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    public function archive(User $user, string $reason): void
    {
        $this->forceFill(['archived_at' => now(), 'archived_by' => $user->id, 'archive_reason' => $reason])->save();
    }

    public function restoreFromArchive(): void
    {
        $this->forceFill(['archived_at' => null, 'archived_by' => null, 'archive_reason' => null])->save();
    }

    /**
     * Archived records can only be reached through the Archive module (FR-048).
     */
    public function resolveRouteBindingQuery($query, $value, $field = null)
    {
        return parent::resolveRouteBindingQuery($query, $value, $field)->whereNull('archived_at');
    }

    #[Scope]
    protected function listed(Builder $query): void
    {
        $query->whereNull($this->qualifyColumn('archived_at'));
    }

    #[Scope]
    protected function archived(Builder $query): void
    {
        $query->whereNotNull($this->qualifyColumn('archived_at'));
    }
}
