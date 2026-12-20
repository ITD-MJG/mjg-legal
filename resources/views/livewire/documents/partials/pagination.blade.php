@if (($pagination['totalPages'] ?? 1) > 1)
    <nav class="flex flex-wrap items-center gap-1" aria-label="Pagination">
        @for ($p = 1; $p <= ($pagination['totalPages'] ?? 1); $p++)
            <a
                href="{{ $this->pageUrl($p) }}"
                class="btn"
                data-variant="{{ $p === ($pagination['currentPage'] ?? 1) ? 'default' : 'outline' }}"
                data-size="sm"
                @if ($p === ($pagination['currentPage'] ?? 1)) aria-current="page" @endif
            >{{ $p }}</a>
        @endfor
    </nav>
@endif
