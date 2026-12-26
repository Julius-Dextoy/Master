@extends('layouts.app')

@section('title', 'Manage Borrower')

@section('content')
    <div>
        <div class="lk-toolbar lk-toolbar-line">
            <button class="lk-btn" type="button" data-bs-toggle="modal" data-bs-target="#borrower-modal" data-mode="Create New">+ Create New Borrower</button>
            <x-filter label="Filter By Area" :options="['San Miguel', 'Trinidad', 'Talibon']" param="area" />
            <x-search server />
        </div>
        <div class="lk-table-wrap">
            <table class="lk-table">
                <thead>
                    <tr>
                        @foreach (['ID', 'Firstname', 'Middlename', 'Lastname', 'Municipality', 'Barangay', 'Purok', 'Birthdate', 'Action'] as $column)
                            <th scope="col">{{ $column }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($borrowers as $borrower)
                        <tr>
                            <td>{{ $borrower->id }}</td>
                            <td>{{ $borrower->firstname }}</td>
                            <td>{{ $borrower->middlename }}</td>
                            <td>{{ $borrower->lastname }}</td>
                            <td>{{ $borrower->municipality }}</td>
                            <td>{{ $borrower->barangay }}</td>
                            <td>{{ $borrower->purok }}</td>
                            <td>{{ $borrower->birthdate->format('m/d/Y') }}</td>
                            <td><x-record-actions modal="borrower-modal" type="borrowers" :record="$borrower" :update-url="route('borrowers.update', $borrower)" :view-url="route('borrowers.show', $borrower)" /></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <x-empty :show="$borrowers->isEmpty()" />
        <x-pages :paginator="$borrowers" />
        <p class="lk-subtitle mt-3">Action icons: view, edit, archive.</p>
    </div>
@endsection

@push('modals')
    <x-person-modal id="borrower-modal" noun="Borrower" :action="route('borrowers.store')" />
    <x-archive-modals noun="Borrower" />
@endpush
