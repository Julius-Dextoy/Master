@extends('layouts.app')

@section('title', 'Manage Loan')

@section('content')
    <div>
        <div class="lk-toolbar lk-toolbar-line">
            <button class="lk-btn" type="button" data-bs-toggle="modal" data-bs-target="#loan-modal" data-mode="Create New">+ Create New Loan</button>
            <a class="lk-btn" href="{{ route('loans.requests') }}">Loan Request <span class="lk-count">{{ $pendingCount }}</span></a>
            <a class="lk-btn" href="{{ route('loans.remittances') }}">Remittances <span class="lk-count">{{ $pendingRemittances }}</span></a>
            <x-filter label="Filter By Area" :options="['San Miguel', 'Talibon', 'Trinidad']" param="area" solid />
            <x-search solid server />
        </div>
        <div class="lk-table-wrap">
            <table class="lk-table lk-table-bold">
                <thead><tr><th scope="col">Collector</th><th scope="col">Total Amount</th><th scope="col">Assigned Area</th><th scope="col">Borrowers Count</th><th scope="col">Collected Amount</th><th scope="col">Action</th></tr></thead>
                <tbody>
                    @foreach ($collectors as $collector)
                        <tr>
                            <td>{{ $collector->fullName() }}</td>
                            <td>{{ number_format((float) $collector->total_amount, 2) }}</td>
                            <td>{{ $collector->municipality.' Bohol' }}</td>
                            <td><strong>{{ $collector->borrowers_count }}</strong></td>
                            <td>{{ number_format((float) $collector->collected_amount, 2) }}</td>
                            <td><a class="lk-btn lk-btn-sm" href="{{ route('loans.collector', $collector) }}">Manage</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <x-empty :show="$collectors->isEmpty()" />
        <x-pages :paginator="$collectors" />
    </div>
@endsection

@push('modals')
    <x-loan-modal :borrowers="$borrowerOptions" :collectors="$collectorOptions" />
@endpush
