<?php

namespace App\Models;

use App\Enums\DocumentStatus;
use Database\Factories\BorrowerDocumentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['document_type', 'file_path', 'original_name', 'file_size', 'uploaded_at'])]
class BorrowerDocument extends Model
{
    /** @use HasFactory<BorrowerDocumentFactory> */
    use HasFactory;

    public const TYPES = ['National ID', 'Valid ID', 'Birth Certificate'];

    protected $table = 'tbl_borrower_documents';

    protected $attributes = ['status' => 'Pending'];

    public function borrower(): BelongsTo
    {
        return $this->belongsTo(Borrower::class);
    }

    public function isPdf(): bool
    {
        return str_ends_with($this->file_path, '.pdf');
    }

    public function review(DocumentStatus $status, ?string $remarks, User $reviewer): void
    {
        $this->forceFill([
            'status' => $status,
            'remarks' => $remarks,
            'verified_by' => $reviewer->id,
            'verified_at' => now(),
        ])->save();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['status' => DocumentStatus::class, 'uploaded_at' => 'datetime', 'verified_at' => 'datetime'];
    }
}
