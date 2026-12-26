@props(['solid' => false, 'server' => false])
<form class="lk-search" role="search" @if ($server) method="GET" action="{{ url()->current() }}" data-server @endif>
    @if ($server)
        @foreach (request()->only(['area', 'status', 'date', 'collector']) as $name => $value)
            <input type="hidden" name="{{ $name }}" value="{{ $value }}">
        @endforeach
    @endif
    <div class="lk-search-box">
        <input type="search" placeholder="Search" aria-label="Search" @if ($server) name="search" value="{{ request()->query('search') }}" maxlength="100" @else data-search @endif>
        @if ($solid)
            <x-icon name="search" />
        @endif
    </div>
    <button @class(['lk-btn', 'lk-btn-outline' => ! $solid]) type="submit">Search</button>
</form>
