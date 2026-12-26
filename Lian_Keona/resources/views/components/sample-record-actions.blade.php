@props(['modal', 'record', 'name'])
<div class="lk-actions">
    <button class="lk-icon-btn lk-icon-eye" type="button" data-bs-toggle="modal" data-bs-target="#{{ $modal }}" data-mode="View" data-values="{{ json_encode($record) }}" aria-label="View {{ $name }}"><x-icon name="eye" /></button>
    <button class="lk-icon-btn lk-icon-edit" type="button" data-bs-toggle="modal" data-bs-target="#{{ $modal }}" data-mode="Edit" data-values="{{ json_encode($record) }}" aria-label="Edit {{ $name }}"><x-icon name="pencil" /></button>
    <x-confirm-button class="lk-icon-btn lk-icon-trash" title="Remove Record" :message="'Remove '.$name.'?'" action="Remove" aria-label="Remove {{ $name }}"><x-icon name="trash" /></x-confirm-button>
</div>
