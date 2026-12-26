<?php

namespace App\Http\Controllers;

use App\Enums\DocumentStatus;
use App\Models\ActivityLog;
use App\Models\Borrower;
use App\Models\BorrowerDocument;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BorrowerDocumentController extends Controller
{
    public function store(Request $request, Borrower $borrower): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(BorrowerDocument::TYPES)],
            'document' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);
        $path = $data['document']->store("borrower-documents/{$borrower->id}", 'local');
        abort_if($path === false, 500, 'The file could not be stored.');
        $borrower->documents()->create([
            'document_type' => $data['type'],
            'file_path' => $path,
            'original_name' => mb_substr($data['document']->getClientOriginalName(), -250),
            'file_size' => $data['document']->getSize(),
            'uploaded_at' => now(),
        ]);
        ActivityLog::record($request->user(), 'document uploaded', "Uploaded {$data['type']} of borrower {$borrower->id}");

        return back()->with('status', "{$data['type']} was uploaded and is pending verification.");
    }

    public function show(Request $request, BorrowerDocument $document): StreamedResponse
    {
        abort_if($document->borrower->isArchived() || Storage::disk('local')->missing($document->file_path), 404);

        return Storage::disk('local')->response(
            $document->file_path,
            $document->original_name,
            ['X-Content-Type-Options' => 'nosniff'],
            $request->boolean('download') ? 'attachment' : 'inline',
        );
    }

    public function verify(Request $request, BorrowerDocument $document): RedirectResponse
    {
        $data = $request->validate(['remarks' => ['nullable', 'string', 'max:250']]);

        return $this->review($request, $document, DocumentStatus::Verified, $data['remarks'] ?? null);
    }

    public function reject(Request $request, BorrowerDocument $document): RedirectResponse
    {
        $data = $request->validate(['remarks' => ['required', 'string', 'max:250']]);

        return $this->review($request, $document, DocumentStatus::Rejected, $data['remarks']);
    }

    private function review(Request $request, BorrowerDocument $document, DocumentStatus $status, ?string $remarks): RedirectResponse
    {
        abort_if($document->borrower->isArchived(), 404);

        if ($document->status !== DocumentStatus::Pending) {
            throw ValidationException::withMessages(['document' => 'This document has already been reviewed.']);
        }

        $document->review($status, $remarks, $request->user());
        $action = strtolower($status->value);
        ActivityLog::record($request->user(), "document {$action}", "{$document->document_type} of borrower {$document->borrower_id} was {$action}");

        return back()->with('status', "{$document->document_type} was {$action}.");
    }
}
