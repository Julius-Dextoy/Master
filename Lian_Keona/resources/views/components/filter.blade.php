@props(['label', 'options', 'solid' => false, 'bold' => false, 'param' => null, 'yellow' => false])
@php($selected = $param ? request()->query($param) : null)
<div class="dropdown" @unless ($param) data-filter-group @endunless>
    <button @class(['lk-btn', 'lk-btn-outline' => ! $solid, 'lk-btn-plain' => ! $solid && ! $bold, 'lk-btn-yellow-text' => $yellow]) type="button" data-bs-toggle="dropdown" aria-expanded="false">
        {{ $selected ?: $label }} @if ($solid || $bold)<span aria-hidden="true">▼</span>@else<x-icon name="chevron" />@endif
    </button>
    <ul class="dropdown-menu">
        @if ($param)
            <li><a @class(['dropdown-item', 'active' => ! $selected]) href="{{ request()->fullUrlWithoutQuery([$param, 'page']) }}">All</a></li>
            @foreach ($options as $option)
                <li><a @class(['dropdown-item', 'active' => $selected === $option]) href="{{ request()->fullUrlWithQuery([$param => $option, 'page' => null]) }}">{{ $option }}</a></li>
            @endforeach
        @else
            <li><button class="dropdown-item active" type="button" data-filter-value="">All</button></li>
            @foreach ($options as $option)
                <li><button class="dropdown-item" type="button" data-filter-value="{{ $option }}">{{ $option }}</button></li>
            @endforeach
        @endif
    </ul>
</div>
