@extends('layouts.app')

@section('title', 'Manage Loans')

@section('content')
    <h2 class="lk-title">Manage Loans</h2>
    <nav class="lk-subtitle" aria-label="Breadcrumb">/<a class="lk-muted text-decoration-none" href="{{ route('loans.index') }}">Manage Loans</a>/Collectors</nav>
    <section class="lk-banner">
        <span class="lk-avatar"><x-icon name="user" /></span>
        <div>Fullname<strong>{{ $collector->fullName() }}</strong></div>
        <div>Assigned Area<strong>{{ $collector->municipality }}</strong></div>
        <div>Total Borrowers<strong>{{ $borrowersCount }}</strong></div>
        <div>Weekly Quota<strong>{{ number_format($weeklyQuota, 2) }}</strong></div>
        <div class="ms-auto d-flex flex-wrap gap-4 lk-no-print">
            <button class="lk-btn" type="button" data-print>Print Record</button>
            <button class="lk-btn" type="button" data-bs-toggle="modal" data-bs-target="#change-collector-modal">Change Collector</button>
        </div>
    </section>
    <div>
        <div class="lk-toolbar mb-3">
            <x-filter label="Filter By Status" :options="array_column(App\Enums\LoanStatus::cases(), 'value')" param="status" solid />
            <x-search solid server />
        </div>
        <div class="lk-table-wrap">
            <table class="lk-table lk-table-bold">
                <thead><tr><th scope="col">ID</th><th scope="col">Fullname</th><th scope="col">Loaned Amount</th><th scope="col">Weekly Fee</th><th scope="col">Balance</th><th scope="col">Start Date</th><th scope="col">Due Date</th><th scope="col">Status</th><th scope="col">Action</th></tr></thead>
                <tbody>
                    @foreach ($loans as $loan)
                        <tr>
                            <td>{{ $loan->number() }}</td>
                            <td>{{ $loan->borrower->fullName() }}</td>
                            <td>{{ $loan->amount }}</td>
                            <td>{{ $loan->weekly_fee }}</td>
                            <td>{{ $loan->balance }}</td>
                            <td>{{ $loan->start_date->format('m/d/Y') }}</td>
                            <td>{{ $loan->due_date?->format('m/d/Y') ?? '—' }}</td>
                            <td class="lk-status {{ $loan->status->colorClass() }}">{{ $loan->status->value }}</td>
                            <td>
                                <div class="lk-actions gap-1">
                                    @if ($loan->status === App\Enums\LoanStatus::FullyPaid)
                                        <x-confirm-button class="lk-btn lk-btn-sm" title="Reloan Request" :message="'File a renewal request for '.$loan->number().' of '.$loan->borrower->fullName().'?'" action="File Request" :url="route('loans.reloan', $loan)">Reloan</x-confirm-button>
                                    @else
                                        <button class="lk-btn lk-btn-sm px-4" type="button" data-bs-toggle="modal" data-bs-target="#loan-modal" data-mode="Edit" data-action="{{ route('loans.update', $loan) }}" data-method="PUT"
                                            data-values="{{ json_encode([...$loan->only(['borrower_id', 'collector_id', 'amount', 'term_weeks', 'interest_rate']), 'start_date' => $loan->start_date->toDateString()]) }}">Edit</button>
                                    @endif
                                    <x-archive-button class="lk-btn lk-btn-sm lk-btn-danger" type="loans" :record="$loan" :name="$loan->borrower->fullName()" :number="$loan->number()" :aria-label="'Remove '.$loan->number()">Remove</x-archive-button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <x-empty :show="$loans->isEmpty()" />
        <x-pages :paginator="$loans" />
    </div>
@endsection

@push('modals')
    <x-loan-modal :borrowers="$borrowerOptions" :collectors="$collectorOptions" />
    <x-archive-modals noun="Loan" />
    <x-modal id="change-collector-modal" title="Change Collector" :action="route('collectors.assign', $collector)" method="PUT" form>
        <p>All open loans of {{ $collector->fullName() }} will be moved to the new collector.</p>
        <label class="lk-field mb-0"><span class="lk-label">New Collector *</span>
            <select class="lk-input" name="collector_id" required>
                <option value="">Select…</option>
                @foreach ($collectorOptions as $id => $name)
                    @continue($id === $collector->id)
                    <option value="{{ $id }}">{{ $name }}</option>
                @endforeach
            </select>
        </label>
        <x-slot:footer>
            <button class="lk-btn lk-btn-outline" type="button" data-bs-dismiss="modal">Cancel</button>
            <button class="lk-btn" type="submit">Save Changes</button>
        </x-slot:footer>
    </x-modal>
@endpush
