@props(['type', 'record', 'name', 'number' => $record->id])
@php($canArchive = auth()->user()->canAccess(App\Enums\Module::Archive))
<button {{ $attributes->merge(['type' => 'button', 'aria-label' => 'Archive '.$name]) }} data-bs-toggle="modal" data-bs-target="{{ $canArchive ? '#archive-modal' : '#access-denied-modal' }}"
    data-action="{{ route('archive.store', [$type, $record->id]) }}" data-values="{{ json_encode(['name' => $name, 'id' => $number]) }}">{{ $slot }}</button>
