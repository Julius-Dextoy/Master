@extends('layouts.app')

@section('title', 'Manage Collector')

@section('content')
    <div>
        <div class="lk-toolbar lk-toolbar-line">
            <button class="lk-btn" type="button" data-bs-toggle="modal" data-bs-target="#collector-modal" data-mode="Create New">+ Create New Collector</button>
            <x-filter label="Filter By Area" :options="['San Miguel', 'Trinidad', 'Talibon']" param="area" bold />
            <x-search solid server />
        </div>
        <div class="lk-table-wrap">
            <table class="lk-table lk-table-bold">
                <thead>
                    <tr>
                        @foreach (['ID', 'Firstname', 'Middlename', 'Lastname', 'Municipality', 'Barangay', 'Purok', 'Birthdate', 'Action'] as $column)
                            <th scope="col">{{ $column }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($collectors as $collector)
                        <tr>
                            <td>{{ $collector->id }}</td>
                            <td>{{ $collector->firstname }}</td>
                            <td>{{ $collector->middlename }}</td>
                            <td>{{ $collector->lastname }}</td>
                            <td>{{ $collector->municipality }}</td>
                            <td>{{ $collector->barangay }}</td>
                            <td>{{ $collector->purok }}</td>
                            <td>{{ $collector->birthdate->format('m/d/Y') }}</td>
                            <td><x-record-actions modal="collector-modal" type="collectors" :record="$collector" :update-url="route('collectors.update', $collector)" /></td>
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
    <x-person-modal id="collector-modal" noun="Collector" :action="route('collectors.store')" />
    <x-archive-modals noun="Collector" />
@endpush
