@props(['id', 'title', 'form' => false, 'action' => null, 'method' => 'POST', 'files' => false])
@php($tag = $form ? 'form' : 'div')
<div {{ $attributes->merge(['class' => 'modal fade lk-modal', 'id' => $id, 'tabindex' => '-1', 'aria-labelledby' => $id.'-title', 'aria-hidden' => 'true']) }}>
    <div class="modal-dialog">
        <{{ $tag }} class="modal-content" @if ($form) method="POST" data-default-action="{{ $action }}" data-default-method="{{ $method }}" @if ($action) action="{{ $action }}" @else data-preview @endif @if ($files) enctype="multipart/form-data" @endif @endif>
            @if ($form)
                @csrf
                <input type="hidden" name="_method" value="{{ $method }}">
            @endif
            <div class="modal-header">
                <h2 class="modal-title" id="{{ $id }}-title" data-value="title">{{ $title }}</h2>
                <button class="lk-close" type="button" data-bs-dismiss="modal" aria-label="Close"><x-icon name="x" /></button>
            </div>
            <div class="modal-body">{{ $slot }}</div>
            <div class="modal-footer">{{ $footer }}</div>
        </{{ $tag }}>
    </div>
</div>
