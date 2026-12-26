@extends('layouts.app')

@section('title', 'Archive')

@php($canRestore = auth()->user()->canAccess(App\Enums\Module::Restore))

@section('content')
    <nav class="lk-toolbar gap-2 mb-3" aria-label="Archive">
        @foreach (['borrowers' => 'Borrowers', 'collectors' => 'Collectors', 'loans' => 'Loans'] as $key => $label)
            <a @class(['lk-btn', 'lk-btn-outline' => $tab !== $key]) href="{{ route('archive.index', $key) }}" @if ($tab === $key) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>
    <div>
        <div class="lk-toolbar lk-toolbar-line">
            <x-filter label="Filter By Date" :options="array_column(App\Enums\DatePeriod::cases(), 'value')" param="date" />
            <x-search server />
        </div>
        <div class="lk-table-wrap">
            <table class="lk-table">
                <thead><tr><th scope="col">{{ $tab === 'loans' ? 'Loan No.' : 'ID' }}</th><th scope="col">{{ $tab === 'collectors' ? 'Collector Name' : 'Borrower Name' }}</th><th scope="col">Date Archived</th><th scope="col">Archived By</th><th scope="col">Reason</th><th scope="col">Action</th></tr></thead>
                <tbody>
                    @foreach ($records as $record)
                        <tr>
                            @php($number = $tab === 'loans' ? $record->number() : $record->id)
                            @php($name = $tab === 'loans' ? $record->borrower->fullName() : $record->fullName())
                            <td>{{ $number }}</td><td>{{ $name }}</td><td>{{ $record->archived_at->format('m/d/Y') }}</td><td>{{ $record->archiver?->username }}</td><td>{{ $record->archive_reason }}</td>
                            <td>
                                @if ($canRestore)
                                    <x-confirm-button class="lk-btn lk-btn-sm" title="Restore Record" :message="'Restore '.$name.' ('.$number.') to the active list?'" action="Restore" :url="route('archive.restore', [$tab, $record->id])"><x-icon name="restore" /> Restore</x-confirm-button>
                                @else
                                    <button class="lk-btn lk-btn-sm" type="button" data-bs-toggle="modal" data-bs-target="#access-denied-modal"><x-icon name="restore" /> Restore</button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <x-empty :show="$records->isEmpty()" />
        <x-pages :paginator="$records" />
    </div>
    <p class="lk-subtitle d-flex align-items-center gap-2 mt-3"><x-icon name="user" class="lk-icon-upload" style="width: 1.4rem" /> Only authorized Admin/Staff can archive and restore records. Archived records are hidden from the active lists.</p>
@endsection

@push('modals')
    <x-access-denied-modal />
@endpush
