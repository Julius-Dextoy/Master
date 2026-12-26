@props(['modal', 'record', 'type', 'updateUrl', 'viewUrl' => null])
@php($name = $record->fullName())
@php($values = json_encode($record->formValues()))
<div class="lk-actions">
    @if ($viewUrl)
        <a class="lk-icon-btn lk-icon-eye" href="{{ $viewUrl }}" aria-label="View {{ $name }}"><x-icon name="eye" /></a>
    @else
        <button class="lk-icon-btn lk-icon-eye" type="button" data-bs-toggle="modal" data-bs-target="#{{ $modal }}" data-mode="View" data-values="{{ $values }}" aria-label="View {{ $name }}"><x-icon name="eye" /></button>
    @endif
    <button class="lk-icon-btn lk-icon-edit" type="button" data-bs-toggle="modal" data-bs-target="#{{ $modal }}" data-mode="Edit" data-action="{{ $updateUrl }}" data-method="PUT" data-values="{{ $values }}" aria-label="Edit {{ $name }}"><x-icon name="pencil" /></button>
    @if ($type === 'collectors')
        <x-archive-button class="lk-icon-btn lk-icon-trash" :$type :$record :$name><x-icon name="trash" /></x-archive-button>
    @else
        <x-archive-button class="lk-icon-btn lk-icon-archive" :$type :$record :$name><x-icon name="archive" /></x-archive-button>
    @endif
</div>
