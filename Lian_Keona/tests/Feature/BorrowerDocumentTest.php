<?php

namespace Tests\Feature;

use App\Enums\DocumentStatus;
use App\Enums\Module;
use App\Models\Borrower;
use App\Models\BorrowerDocument;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BorrowerDocumentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->travelTo('2026-12-16 10:00:00');
    }

    public function test_document_is_uploaded_previewed_and_verified(): void
    {
        Storage::fake('local');
        $borrower = Borrower::factory()->create();
        $staff = $this->userWith(Module::Borrowers);

        $this->actingAs($staff)->post("/borrowers/{$borrower->id}/documents", ['type' => 'Valid ID', 'document' => UploadedFile::fake()->image('front.jpg')])->assertSessionHasNoErrors();
        $document = BorrowerDocument::sole();
        $this->assertSame([DocumentStatus::Pending, 'front.jpg'], [$document->status, $document->original_name]);
        Storage::disk('local')->assertExists($document->file_path);
        $this->get("/borrowers/{$borrower->id}")->assertSee('front.jpg');
        $this->get("/documents/{$document->id}")->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->put("/documents/{$document->id}/verify")->assertSessionHasNoErrors();
        $this->assertSame([DocumentStatus::Verified, $staff->id], [$document->refresh()->status, $document->verified_by]);
        $this->put("/documents/{$document->id}/reject", ['remarks' => 'Late'])->assertSessionHasErrors('document');
    }

    public function test_only_images_and_pdf_up_to_5_mb_are_accepted(): void
    {
        Storage::fake('local');
        $url = '/borrowers/'.Borrower::factory()->create()->id.'/documents';
        $this->actingAs($this->userWith(Module::Borrowers));

        foreach ([UploadedFile::fake()->create('id.pdf', 5121, 'application/pdf'), UploadedFile::fake()->create('id.exe', 1, 'application/x-msdownload')] as $file) {
            $this->post($url, ['type' => 'Valid ID', 'document' => $file])->assertSessionHasErrors('document');
        }

        $this->assertDatabaseEmpty('tbl_borrower_documents');
    }

    public function test_rejection_requires_remarks_and_a_new_upload_replaces_it_in_the_list(): void
    {
        $document = BorrowerDocument::factory()->create();
        $this->actingAs($this->userWith(Module::Borrowers));

        $this->put("/documents/{$document->id}/reject")->assertSessionHasErrors('remarks');
        $this->put("/documents/{$document->id}/reject", ['remarks' => 'Blurred'])->assertSessionHasNoErrors();
        $this->assertSame('Blurred', $document->refresh()->remarks);

        $newer = BorrowerDocument::factory()->for($document->borrower)->create();
        $listed = $this->get("/borrowers/{$document->borrower_id}")->viewData('documents');
        $this->assertSame([$newer->id], $listed->pluck('id')->all());
    }

    public function test_missing_file_is_reported_as_not_found(): void
    {
        Storage::fake('local');
        $document = BorrowerDocument::factory()->create();

        $this->actingAs($this->userWith(Module::Borrowers))->get("/documents/{$document->id}")->assertNotFound();
    }

    public function test_documents_need_the_borrowers_module(): void
    {
        $document = BorrowerDocument::factory()->create();

        $this->actingAs($this->userWith(Module::Loans))->get("/documents/{$document->id}")->assertForbidden();
    }

    private function userWith(Module ...$modules): User
    {
        return User::factory()->for(Role::factory()->create(['views' => array_column($modules, 'value')]))->create();
    }
}
