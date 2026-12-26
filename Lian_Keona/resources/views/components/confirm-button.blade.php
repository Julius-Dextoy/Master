@props(['title', 'message', 'action', 'url' => null, 'method' => 'POST'])
<button {{ $attributes->merge(['type' => 'button']) }} data-bs-toggle="modal" data-bs-target="#confirm-modal"
    @if ($url) data-action="{{ $url }}" data-method="{{ $method }}" @endif
    data-values="{{ json_encode(['title' => $title, 'message' => $message, 'action' => $action]) }}">{{ $slot }}</button>
