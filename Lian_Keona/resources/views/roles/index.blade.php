@extends('layouts.app')

@section('title', 'Manage Role')

@section('content')
    <div>
        <div class="lk-toolbar lk-toolbar-line">
            <button class="lk-btn lk-btn-yellow-text" type="button" data-bs-toggle="modal" data-bs-target="#role-modal" data-mode="Create New">+ Create New Role</button>
            <div class="lk-toolbar-end"><x-filter label="Filter By Area" :options="$areas" param="area" solid yellow /></div>
        </div>
        <div class="lk-table-wrap">
            <table class="lk-table">
                <thead><tr><th scope="col">ID</th><th scope="col">Role Name</th><th scope="col">Viewed Features</th><th scope="col">Description</th><th scope="col">Action</th></tr></thead>
                <tbody>
                    @foreach ($roles as $role)
                        @php($values = json_encode($role->only(['name', 'description', 'views'])))
                        <tr>
                            <td class="py-4">{{ $role->id }}</td><td>{{ $role->name }}</td>
                            <td>{{ implode(', ', array_map(fn (string $view): string => App\Enums\Module::from($view)->name, $role->views)) }}</td><td>{{ $role->description }}</td>
                            <td>
                                <div class="lk-actions">
                                    <button class="lk-icon-btn lk-icon-eye" type="button" data-bs-toggle="modal" data-bs-target="#role-modal" data-mode="View" data-values="{{ $values }}" aria-label="View {{ $role->name }}"><x-icon name="eye" /></button>
                                    <button class="lk-icon-btn lk-icon-edit" type="button" data-bs-toggle="modal" data-bs-target="#role-modal" data-mode="Edit" data-action="{{ route('roles.update', $role) }}" data-method="PUT" data-values="{{ $values }}" aria-label="Edit {{ $role->name }}"><x-icon name="pencil" /></button>
                                    <x-confirm-button class="lk-icon-btn lk-icon-trash" title="Remove Role" :message="'Remove the role '.$role->name.'? Only a role without accounts can be removed.'" action="Remove" :url="route('roles.destroy', $role)" method="DELETE" aria-label="Remove {{ $role->name }}"><x-icon name="trash" /></x-confirm-button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection

@push('modals')
    <x-record-modal id="role-modal" noun="Role" :action="route('roles.store')" :fields="[
        'name' => ['label' => 'Role Name'],
        'description' => ['label' => 'Description', 'required' => false],
    ]">
        <fieldset>
            <legend class="lk-label">Viewed Features</legend>
            <div class="lk-form-row">
                @foreach (App\Enums\Module::cases() as $module)
                    <label class="lk-switch-label mb-2"><input class="lk-switch" type="checkbox" role="switch" name="views[]" value="{{ $module->value }}" data-checked-by="views"> {{ $module->name }}</label>
                @endforeach
            </div>
        </fieldset>
    </x-record-modal>
@endpush
