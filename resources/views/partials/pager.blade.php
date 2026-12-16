@if ($paginator->hasPages())
    @php
        $now = $paginator->currentPage();
        $last = $paginator->lastPage();
        $window = collect(range(1, $last))->filter(fn ($p) => $p === 1 || $p === $last || abs($p - $now) <= 1)->values();
        $prev = null;
    @endphp
    <nav class="pager" aria-label="Halaman hasil">
        @if ($paginator->onFirstPage())
            <span class="is-gap" aria-hidden="true"></span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Halaman sebelumnya"><x-ico name="chevron-left"/></a>
        @endif
        @foreach ($window as $p)
            @if ($prev !== null && $p - $prev > 1)<span class="is-gap">...</span>@endif
            @if ($p === $now)<span class="is-current" aria-current="page">{{ $p }}</span>
            @else<a href="{{ $paginator->url($p) }}">{{ $p }}</a>@endif
            @php $prev = $p; @endphp
        @endforeach
        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Halaman berikutnya"><x-ico name="chevron-right"/></a>
        @endif
    </nav>
@endif
