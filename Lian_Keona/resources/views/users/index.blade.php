@extends('layouts.app')

@section('title', 'Manage User')

@section('content')
    <div>
        <div class="lk-toolbar lk-toolbar-line">
            <button class="lk-btn" type="button" data-bs-toggle="modal" data-bs-target="#user-modal" data-mode="Create New">+ Create New User</button>
            <div class="lk-toolbar-end"><x-filter label="Filter By Role" :options="array_values($roleOptions)" param="role" solid /></div>
        </div>
        <div class="lk-table-wrap">
            <table class="lk-table lk-table-bold">
                <thead><tr><th scope="col">User ID</th><th scope="col">Fullname</th><th scope="col">Address</th><th scope="col">Role</th><th scope="col">Status</th><th scope="col">Action</th></tr></thead>
                <tbody>
                    @foreach ($users as $user)
                        <tr>
                            <td>{{ $user->id }}</td><td>{{ $name = $user->displayName() }}</td><td>{{ ($user->collector ?? $user->borrower)?->address() ?? '—' }}</td><td>{{ $user->role->name }}</td>
                            <td @class(['lk-status', 'lk-green' => $user->isActive(), 'lk-red' => ! $user->isActive()])>{{ $user->status }}</td>
                            <td>
                                @php($values = json_encode($user->only(['username', 'role_id', 'status'])))
                                <div class="lk-actions">
                                    <button class="lk-icon-btn lk-icon-eye" type="button" data-bs-toggle="modal" data-bs-target="#user-modal" data-mode="View" data-values="{{ $values }}" aria-label="View {{ $name }}"><x-icon name="eye" /></button>
                                    <button class="lk-icon-btn lk-icon-edit" type="button" data-bs-toggle="modal" data-bs-target="#user-modal" data-mode="Edit" data-action="{{ route('users.update', $user) }}" data-method="PUT" data-values="{{ $values }}" aria-label="Edit {{ $name }}"><x-icon name="pencil" /></button>
                                    @if ($user->isActive() && ! $user->is(auth()->user()))
                                        <x-confirm-button class="lk-icon-btn lk-icon-trash" title="Deactivate Account" :message="'Deactivate the account of '.$name.'? The records are kept.'" action="Deactivate" :url="route('users.deactivate', $user)" method="PUT" aria-label="Deactivate {{ $name }}"><x-icon name="trash" /></x-confirm-button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <x-empty :show="$users->isEmpty()" />
        <x-pages :paginator="$users" />
    </div>
@endsection

@push('modals')
    <x-record-modal id="user-modal" noun="User" :action="route('users.store')" :fields="[
        'username' => ['label' => 'Username'],
        'password' => ['label' => 'Password (blank keeps the current one)', 'type' => 'password', 'required' => false],
        'role_id' => ['label' => 'Role', 'options' => $roleOptions],
        'status' => ['label' => 'Status', 'options' => ['Active', 'Inactive']],
        'collector_id' => ['label' => 'Collector Record (Collector role)', 'options' => $collectorOptions, 'required' => false, 'createOnly' => true],
        'borrower_id' => ['label' => 'Borrower Record (Borrower role)', 'options' => $borrowerOptions, 'required' => false, 'createOnly' => true],
    ]" />
@endpush
