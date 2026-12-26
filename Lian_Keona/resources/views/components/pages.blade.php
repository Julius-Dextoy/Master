@props(['count' => 3, 'current' => 2, 'arrows' => true, 'paginator' => null])
@if ($paginator?->hasPages())
    <nav class="lk-pages" aria-label="Pages">
        @if ($paginator->previousPageUrl())
            <a class="lk-page" href="{{ $paginator->previousPageUrl() }}">Previous</a>
        @endif
        @foreach (range(max(1, $paginator->currentPage() - 2), min($paginator->lastPage(), $paginator->currentPage() + 2)) as $page)
            <a @class(['lk-page', 'active' => $page === $paginator->currentPage()]) href="{{ $paginator->url($page) }}" @if ($page === $paginator->currentPage()) aria-current="page" @endif>{{ $page }}</a>
        @endforeach
        @if ($paginator->nextPageUrl())
            <a class="lk-page" href="{{ $paginator->nextPageUrl() }}">Next</a>
        @endif
    </nav>
@elseif ($paginator === null)
<nav class="lk-pages" aria-label="Pages">
    @if ($arrows)
        <button class="lk-page" type="button" data-preview>Previous</button>
    @endif
    @foreach (range(1, $count) as $page)
        <button @class(['lk-page', 'active' => $page === $current]) type="button" data-preview @if ($page === $current) aria-current="page" @endif>{{ $page }}</button>
    @endforeach
    @if ($arrows)
        <button class="lk-page" type="button" data-preview>Next</button>
    @endif
</nav>
@endif
