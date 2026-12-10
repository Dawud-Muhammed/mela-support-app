<nav class="flex flex-wrap items-center justify-between gap-3" aria-label="Case queue pagination">
    <p class="text-muted text-sm">
        Showing {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} of {{ $paginator->total() }}
    </p>

    <div class="flex flex-wrap items-center gap-1.5">
        @if ($paginator->onFirstPage())
            <span class="button-secondary" aria-disabled="true">Previous</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="button-secondary">Previous</a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="text-muted hidden px-1 sm:inline" aria-hidden="true">{{ $element }}</span>
            @else
                @foreach ($element as $page => $url)
                    @if ($page === $paginator->currentPage())
                        <span class="hidden h-11 min-w-11 items-center justify-center rounded-[.65rem] bg-[var(--accent-soft)] px-2 text-sm font-semibold text-[var(--accent-ink)] sm:inline-flex" aria-current="page" aria-label="Page {{ $page }}">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" class="button-secondary hidden min-w-11 px-2 sm:inline-flex" aria-label="Go to page {{ $page }}">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="button-secondary">Next</a>
        @else
            <span class="button-secondary" aria-disabled="true">Next</span>
        @endif
    </div>
</nav>
