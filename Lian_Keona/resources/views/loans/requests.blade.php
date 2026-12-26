@extends('layouts.app')

@section('title', 'Loan Request')

@section('content')
    <div>
        <div class="lk-toolbar lk-toolbar-line">
            <button class="lk-btn lk-btn-outline" type="button" data-bs-toggle="modal" data-bs-target="#loan-modal" data-mode="Create New">+ Create New Loan</button>
            <a class="lk-btn" href="{{ route('loans.requests') }}" aria-current="page">Loan Request</a>
            <x-filter label="Filter By Date" :options="array_column(App\Enums\DatePeriod::cases(), 'value')" param="date" bold />
            <x-search solid server />
        </div>
        <div class="lk-table-wrap">
            <table class="lk-table lk-table-bold">
                <thead><tr><th scope="col">Borrower Fullname</th><th scope="col">Amount</th><th scope="col">Location</th><th scope="col">Status</th><th scope="col">Action</th></tr></thead>
                <tbody>
                    @foreach ($requests as $loanRequest)
                        <tr>
                            <td>{{ $name = $loanRequest->borrower->fullName() }}</td>
                            <td>{{ $loanRequest->amount }}</td>
                            <td>{{ $loanRequest->borrower->address() }}</td>
                            <td class="lk-status lk-orange">{{ $loanRequest->status->value }}</td>
                            <td>
                                @php($values = json_encode(['borrower' => $name, 'terms' => "₱{$loanRequest->amount}, {$loanRequest->term_weeks} weeks, {$loanRequest->interest_rate}% interest", 'collector_id' => $loanRequest->collector_id ?? '', 'start_date' => ($loanRequest->start_date ?? today())->toDateString()]))
                                <div class="lk-actions gap-1">
                                    <button class="lk-btn lk-btn-sm" type="button" data-bs-toggle="modal" data-bs-target="#accept-modal" data-action="{{ route('loan-requests.update', $loanRequest) }}" data-values="{{ $values }}">Accept</button>
                                    <button class="lk-btn lk-btn-sm lk-btn-danger" type="button" data-bs-toggle="modal" data-bs-target="#decline-modal" data-action="{{ route('loan-requests.update', $loanRequest) }}" data-values="{{ $values }}">Declined</button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <x-empty :show="$requests->isEmpty()" />
        <x-pages :paginator="$requests" />
    </div>
@endsection

@push('modals')
    <x-loan-modal :borrowers="$borrowerOptions" :collectors="$collectorOptions" />
    <x-modal id="accept-modal" title="Accept Loan Request" method="PUT" form>
        <input type="hidden" name="decision" value="approve">
        <p>Accept the loan request of <strong data-value="borrower"></strong> (<span data-value="terms"></span>)? The loan and its payment schedule will be created.</p>
        <div class="lk-form-row">
            <label class="lk-field"><span class="lk-label">Collector *</span>
                <select class="lk-input" name="collector_id" data-value="collector_id" required>
                    <option value="">Select…</option>
                    @foreach ($collectorOptions as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="lk-field"><span class="lk-label">Start Date *</span><input class="lk-input" name="start_date" data-value="start_date" type="date" required></label>
        </div>
        <x-slot:footer>
            <button class="lk-btn lk-btn-outline" type="button" data-bs-dismiss="modal">Cancel</button>
            <button class="lk-btn" type="submit">Accept</button>
        </x-slot:footer>
    </x-modal>
    <x-modal id="decline-modal" title="Decline Loan Request" method="PUT" form>
        <input type="hidden" name="decision" value="reject">
        <p>Decline the loan request of <strong data-value="borrower"></strong> (<span data-value="terms"></span>)?</p>
        <label class="lk-field mb-0"><span class="lk-label">Remarks *</span><textarea class="lk-input" name="remarks" rows="3" maxlength="250" required></textarea></label>
        <x-slot:footer>
            <button class="lk-btn lk-btn-outline" type="button" data-bs-dismiss="modal">Cancel</button>
            <button class="lk-btn lk-btn-danger" type="submit">Decline</button>
        </x-slot:footer>
    </x-modal>
@endpush
