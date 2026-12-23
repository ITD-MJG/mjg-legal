@props(['label', 'column', 'sortColumn', 'sortDir', 'action' => 'sortBy'])

@php
    $active = $sortColumn === $column;
    $ariaSort = $active ? ($sortDir === 'desc' ? 'descending' : 'ascending') : 'none';
@endphp

<th {{ $attributes }} aria-sort="{{ $ariaSort }}">
    <button
        type="button"
        wire:click="{{ $action }}('{{ $column }}')"
        class="inline-flex items-center gap-1 rounded-sm text-left font-medium hover:text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
    >
        <span>{{ $label }}</span>
        @if ($active && $sortDir === 'asc')
            <span aria-hidden="true">&uarr;</span>
        @elseif ($active && $sortDir === 'desc')
            <span aria-hidden="true">&darr;</span>
        @else
            <span class="opacity-50" aria-hidden="true">&#8597;</span>
        @endif
    </button>
</th>
