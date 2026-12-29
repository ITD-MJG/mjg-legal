@props(['paginator', 'perPage', 'perPageOptions' => [5, 10, 25, 50, 0], 'model' => 'perPage'])

@if ($paginator->total() > 0)
    @php
        $page = $paginator->getPageName();
        $current = $paginator->currentPage();
        $last = $paginator->lastPage();

        // Five pages around the current one, plus the first and last; null is a gap.
        $start = max(1, min($current - 2, $last - 4));
        $end = min($last, $start + 4);
        $numbers = [
            ...$start > 1 ? [1] : [],
            ...$start > 2 ? [null] : [],
            ...range($start, $end),
            ...$end < $last - 1 ? [null] : [],
            ...$end < $last ? [$last] : [],
        ];
    @endphp
    <div class="mt-3 grid items-center gap-3 lg:grid-cols-[1fr_auto_1fr]">
        <p class="text-sm text-muted-foreground">
            Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }} data
        </p>

        <div class="flex items-center gap-2 text-sm">
            <label for="per-page-{{ $paginator->getPageName() }}">Baris per halaman</label>
            <select id="per-page-{{ $paginator->getPageName() }}" class="input h-8 w-auto py-1 text-sm" wire:model.live="{{ $model }}">
                @foreach ($perPageOptions as $option)
                    <option value="{{ $option }}" @selected((int) $perPage === (int) $option)>{{ $option === 0 ? 'All' : $option }}</option>
                @endforeach
            </select>
        </div>

        @if ($last > 1)
        <nav class="flex flex-wrap items-center gap-1 lg:justify-end" aria-label="Navigasi halaman">
            <button type="button" class="btn" data-variant="outline" data-size="sm"
                wire:click="previousPage('{{ $page }}')" @disabled($paginator->onFirstPage())>Sebelumnya</button>
            @foreach ($numbers as $number)
                @if ($number === null)
                    <span class="px-1 text-muted-foreground">…</span>
                @else
                    <button type="button" class="btn" data-size="sm" data-variant="{{ $number === $current ? 'primary' : 'ghost' }}"
                        wire:click="gotoPage({{ $number }}, '{{ $page }}')"
                        @if ($number === $current) aria-current="page" @endif>{{ $number }}</button>
                @endif
            @endforeach
            <button type="button" class="btn" data-variant="outline" data-size="sm"
                wire:click="nextPage('{{ $page }}')" @disabled(! $paginator->hasMorePages())>Berikutnya</button>
        </nav>
        @endif
    </div>
@endif
