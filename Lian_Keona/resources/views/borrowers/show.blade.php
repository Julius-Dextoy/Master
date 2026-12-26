@extends('layouts.app')

@section('title', $borrower->fullName())

@php
    $statusClass = ['Verified' => 'lk-green', 'Pending' => 'lk-orange', 'Rejected' => 'lk-red'];
    $counts = $documents->countBy(fn ($document) => $document->status->value);
@endphp

@section('content')
    <section class="lk-card d-flex flex-wrap align-items-center gap-3 mb-3">
        <x-icon name="user" style="width: 3.2rem; height: 3.2rem; color: var(--lk-header); margin-right: 1.8rem" />
        <div>
            <h2 class="lk-heading m-0" style="color: inherit">{{ $borrower->fullName() }}</h2>
            <p class="lk-subtitle">Borrower ID: {{ $borrower->id }} &nbsp;|&nbsp; {{ $borrower->address() }}</p>
        </div>
        <div class="ms-auto d-flex gap-3 lk-status">
            @foreach ($statusClass as $status => $class)
                <span class="{{ $class }}">{{ $counts[$status] ?? 0 }} {{ $status }}</span>
            @endforeach
        </div>
    </section>
    <nav class="lk-toolbar gap-2 mb-3" aria-label="Borrower record">
        @foreach (['profile' => 'Profile', 'loans' => 'Loans', 'documents' => 'Documents', 'payments' => 'Payments'] as $key => $label)
            <a @class(['lk-btn', 'lk-btn-outline' => $tab !== $key]) href="{{ route('borrowers.show', [$borrower, $key]) }}" @if ($tab === $key) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>

    @if ($tab === 'profile')
        <section class="lk-card">
            <h2 class="lk-heading">Personal Details</h2>
            <dl class="lk-form-row lk-doc-info">
                @foreach (['firstname' => 'Firstname', 'middlename' => 'Middlename', 'lastname' => 'Lastname', 'birthdate' => 'Birthdate', 'gender' => 'Gender', 'contact_no' => 'Contact Number', 'municipality' => 'Municipality', 'barangay' => 'Barangay', 'purok' => 'Purok', 'status' => 'Status'] as $key => $label)
                    <div><dt>{{ $label }}</dt><dd>{{ $key === 'birthdate' ? $borrower->birthdate->format('m/d/Y') : ($borrower->$key ?? '—') }}</dd></div>
                @endforeach
            </dl>
        </section>
    @elseif ($tab === 'loans')
        <div class="lk-table-wrap">
            <table class="lk-table">
                <thead><tr><th scope="col">ID</th><th scope="col">Loaned Amount</th><th scope="col">Weekly Fee</th><th scope="col">Balance</th><th scope="col">Start Date</th><th scope="col">Due Date</th><th scope="col">Status</th></tr></thead>
                <tbody>
                    @foreach ($loans as $loan)
                        <tr><td>{{ $loan->number() }}</td><td>{{ $loan->amount }}</td><td>{{ $loan->weekly_fee }}</td><td>{{ $loan->balance }}</td><td>{{ $loan->start_date->format('m/d/Y') }}</td><td>{{ $loan->due_date?->format('m/d/Y') ?? '—' }}</td><td class="lk-status {{ $loan->status->colorClass() }}">{{ $loan->status->value }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <x-empty :show="$loans->isEmpty()" />
    @elseif ($tab === 'payments')
        <div class="lk-table-wrap">
            <table class="lk-table">
                <thead><tr><th scope="col">Reference No.</th><th scope="col">Loan No.</th><th scope="col">Amount</th><th scope="col">Date</th><th scope="col">Payment Method</th><th scope="col">Status</th></tr></thead>
                <tbody>
                    @foreach ($payments as $payment)
                        <tr><td>{{ $payment->reference_no }}</td><td>{{ $payment->loan->number() }}</td><td>{{ $payment->amount }}</td><td>{{ $payment->date->format('m/d/Y') }}</td><td>{{ $payment->payment_method->label() }}</td><td @class(['lk-status', 'lk-green' => $payment->status === 'posted', 'lk-red' => $payment->status !== 'posted'])>{{ ucfirst($payment->status) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <x-empty :show="$payments->isEmpty()" />
        <x-pages :paginator="$payments" />
    @else
        <div data-filter-area>
            <div class="lk-toolbar lk-toolbar-line">
                <button class="lk-btn" type="button" data-bs-toggle="modal" data-bs-target="#upload-modal"><x-icon name="upload" /> Upload Document</button>
                <x-filter label="Filter By Status" :options="array_keys($statusClass)" />
            </div>
            <div class="lk-table-wrap">
                <table class="lk-table">
                    <thead><tr><th scope="col">Document Type</th><th scope="col">File</th><th scope="col">Date Uploaded</th><th scope="col">Status</th><th scope="col">Remarks</th><th scope="col">Action</th></tr></thead>
                    <tbody>
                        @foreach ($documents as $document)
                            @php($values = json_encode([
                                'type' => $document->document_type,
                                'date' => $document->uploaded_at->format('m/d/Y'),
                                'status' => $document->status->value,
                                'remarks' => $document->remarks ?? '—',
                                'description' => $document->document_type.' ('.$document->original_name.')',
                                'fileSize' => $document->original_name.' ('.number_format(max($document->file_size / 1048576, 0.1), 1).' MB)',
                                'image' => $document->isPdf() ? null : route('documents.show', $document),
                                'pdf' => $document->isPdf() ? route('documents.show', $document) : null,
                                'download' => route('documents.show', [$document, 'download' => 1]),
                                'verifyUrl' => route('documents.verify', $document),
                                'rejectUrl' => route('documents.reject', $document),
                            ]))
                            <tr>
                                <td>{{ $document->document_type }}</td>
                                <td>{{ $document->original_name }}</td>
                                <td>{{ $document->uploaded_at->format('m/d/Y') }}</td>
                                <td class="lk-status {{ $statusClass[$document->status->value] }}">{{ $document->status->value }}</td>
                                <td>{{ $document->remarks ?? '—' }}</td>
                                <td>
                                    <div class="lk-actions">
                                        <button class="lk-icon-btn lk-icon-eye" type="button" data-bs-toggle="modal" data-bs-target="#preview-modal" data-values="{{ $values }}" aria-label="Preview {{ $document->document_type }}"><x-icon name="eye" /></button>
                                        @if ($document->status === App\Enums\DocumentStatus::Rejected)
                                            <button class="lk-icon-btn lk-icon-upload" type="button" data-bs-toggle="modal" data-bs-target="#upload-modal" data-values="{{ $values }}" aria-label="Upload {{ $document->document_type }} again"><x-icon name="upload" /></button>
                                        @elseif ($document->status === App\Enums\DocumentStatus::Pending)
                                            <button class="lk-icon-btn lk-icon-check" type="button" data-bs-toggle="modal" data-bs-target="#verify-modal" data-action-key="verifyUrl" data-values="{{ $values }}" aria-label="Verify {{ $document->document_type }}"><x-icon name="check" /></button>
                                            <button class="lk-icon-btn lk-icon-x" type="button" data-bs-toggle="modal" data-bs-target="#reject-modal" data-action-key="rejectUrl" data-values="{{ $values }}" aria-label="Reject {{ $document->document_type }}"><x-icon name="x" /></button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <x-empty :show="$documents->isEmpty()" />
        </div>
    @endif
@endsection

@if ($tab === 'documents')
    @push('modals')
        <x-modal id="upload-modal" title="Upload Document" :action="route('documents.store', $borrower)" files form>
            <div class="lk-form-row">
                <label class="lk-field"><span class="lk-label">Borrower</span><input class="lk-input" value="{{ $borrower->fullName() }}" readonly></label>
                <label class="lk-field"><span class="lk-label">Document Type *</span>
                    <select class="lk-input" name="type" data-value="type" required>
                        @foreach (App\Models\BorrowerDocument::TYPES as $type)
                            <option>{{ $type }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
            <span class="lk-label">Scanned Image or PDF *</span>
            <div class="lk-dropzone">
                <x-icon name="upload" />
                <p class="mb-2">Drag and drop a file here, or</p>
                <button class="lk-btn" type="button">Choose File</button>
                <input type="file" name="document" accept=".jpg,.jpeg,.png,.pdf" aria-label="Document file" hidden>
                <p class="lk-subtitle mt-2">Accepted: JPG, PNG, PDF &nbsp;|&nbsp; Max size: 5 MB</p>
            </div>
            <p class="lk-red mt-2 mb-0" data-file-error role="alert"></p>
            <div class="lk-card lk-file" hidden><x-icon name="transaction" class="lk-icon-upload" /><div><strong></strong><small class="d-block lk-muted"></small></div></div>
            <x-slot:footer>
                <button class="lk-btn lk-btn-outline" type="button" data-bs-dismiss="modal">Cancel</button>
                <button class="lk-btn" type="submit">Upload</button>
            </x-slot:footer>
        </x-modal>
        <x-modal id="reject-modal" title="Reject Document" method="PUT" style="--lk-modal-top: 12.5rem" form>
            <div class="lk-form-row">
                <label class="lk-field"><span class="lk-label">Borrower</span><input class="lk-input" value="{{ $borrower->fullName() }}" readonly></label>
                <label class="lk-field"><span class="lk-label">Document</span><input class="lk-input" data-value="description" readonly></label>
            </div>
            <label class="lk-field mb-0"><span class="lk-label">Remarks * <small>(required when rejecting)</small></span><textarea class="lk-input" name="remarks" rows="3" required></textarea></label>
            <x-slot:footer>
                <button class="lk-btn lk-btn-outline" type="button" data-bs-dismiss="modal">Cancel</button>
                <button class="lk-btn lk-btn-danger" type="submit">Reject Document</button>
            </x-slot:footer>
        </x-modal>
        <x-modal id="verify-modal" title="Verify Document" style="--lk-modal-top: 13.4rem; --lk-modal-width: 46.8rem" method="PUT" form>
            <div class="lk-message"><x-icon name="check" class="lk-icon-check" /><div>Mark <strong data-value="type"></strong> of <strong>{{ $borrower->fullName() }}</strong> as <strong class="lk-green">Verified</strong>?</div></div>
            <label class="lk-field mb-0"><span class="lk-label">Remarks (optional)</span><textarea class="lk-input" name="remarks" rows="3"></textarea></label>
            <x-slot:footer>
                <button class="lk-btn lk-btn-outline" type="button" data-bs-dismiss="modal">Cancel</button>
                <button class="lk-btn" type="submit">Verify Document</button>
            </x-slot:footer>
        </x-modal>
        <x-modal id="preview-modal" title="Document Preview" class="lk-modal-wide">
            <div class="row g-4">
                <div class="col-lg-7">
                    <div class="lk-doc-stage">
                        <div class="lk-doc-sheet">
                            <img data-source="image" alt="Uploaded document" hidden>
                            <iframe data-source="pdf" title="Uploaded document" hidden></iframe>
                        </div>
                    </div>
                    <div class="lk-actions mt-3">
                        <button class="lk-btn lk-btn-outline lk-btn-sm" type="button" data-zoom="-0.25">Zoom -</button>
                        <button class="lk-btn lk-btn-outline lk-btn-sm" type="button" data-zoom="0.25">Zoom +</button>
                        <button class="lk-btn lk-btn-outline lk-btn-sm" type="button" data-rotate>Rotate</button>
                        <a class="lk-btn lk-btn-outline lk-btn-sm" data-link="download">Download</a>
                    </div>
                </div>
                <dl class="col-lg-5 lk-doc-info mb-0">
                    <dt>Borrower</dt><dd>{{ $borrower->fullName() }}</dd>
                    <dt>Document Type</dt><dd data-value="type"></dd>
                    <dt>File</dt><dd data-value="fileSize"></dd>
                    <dt>Date Uploaded</dt><dd data-value="date"></dd>
                    <dt>Status</dt><dd class="lk-status" data-value="status"></dd>
                    <dt>Remarks</dt><dd data-value="remarks"></dd>
                </dl>
            </div>
            <x-slot:footer>
                <button class="lk-btn lk-btn-outline" type="button" data-bs-dismiss="modal">Close</button>
                <button class="lk-btn lk-btn-danger" type="button" data-bs-toggle="modal" data-bs-target="#reject-modal" data-action-key="rejectUrl" data-forward data-show-when="Pending">Reject</button>
                <button class="lk-btn" type="button" data-bs-toggle="modal" data-bs-target="#verify-modal" data-action-key="verifyUrl" data-forward data-show-when="Pending">Verify</button>
            </x-slot:footer>
        </x-modal>
    @endpush
@endif
