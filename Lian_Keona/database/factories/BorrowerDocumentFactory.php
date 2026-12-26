<?php

namespace Database\Factories;

use App\Models\Borrower;
use App\Models\BorrowerDocument;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BorrowerDocument>
 */
class BorrowerDocumentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'borrower_id' => Borrower::factory(),
            'document_type' => 'Valid ID',
            'file_path' => 'borrower-documents/sample.pdf',
            'original_name' => 'valid_id.pdf',
            'file_size' => 1024,
            'uploaded_at' => now(),
        ];
    }
}
