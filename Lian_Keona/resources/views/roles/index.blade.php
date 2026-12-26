@extends('layouts.app')

@section('title', 'Manage Role')
@section('sample', 'yes')

@section('content')
    <div data-filter-area>
        <div class="lk-toolbar lk-toolbar-line">
            <button class="lk-btn lk-btn-yellow-text" type="button" data-bs-toggle="modal" data-bs-target="#role-modal" data-mode="Create New">+ Create New Role</button>
            <div class="lk-toolbar-end"><button class="lk-btn lk-btn-yellow-text" type="button" data-preview>Filter By Area <span aria-hidden="true">▼</span></button></div>
        </div>
        <div class="lk-table-wrap">
            <table class="lk-table">
                <thead><tr><th scope="col">ID</th><th scope="col">Role Name</th><th scope="col">Viewed Features</th><th scope="col">Description</th><th scope="col">Action</th></tr></thead>
                <tbody>
                    @foreach ($roles as $role)
                        <tr>
                            <td class="py-4">{{ $role['id'] }}</td><td>{{ $role['name'] }}</td><td>{{ $role['features'] }}</td><td>{{ $role['description'] }}</td>
                            <td><x-sample-record-actions modal="role-modal" :record="$role" :name="$role['name']" /></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection

@push('modals')
    <x-record-modal id="role-modal" noun="Role" :fields="[
        'name' => ['label' => 'Role Name'],
        'description' => ['label' => 'Description', 'required' => false],
    ]">
        <fieldset>
            <legend class="lk-label">Viewed Features</legend>
            <div class="lk-form-row">
                @foreach (App\Enums\Module::cases() as $module)
                    <label class="lk-switch-label mb-2"><input class="lk-switch" type="checkbox" role="switch" name="views[]" value="{{ $module->value }}"> {{ $module->name }}</label>
                @endforeach
            </div>
        </fieldset>
    </x-record-modal>
@endpush
