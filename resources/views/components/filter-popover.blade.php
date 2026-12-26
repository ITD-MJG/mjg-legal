@props([
    'name',
    'count' => 0,
    'apply' => 'applyFilters',
    'reset' => 'resetFilters',
])

{{-- wire:ignore.self keeps the dropdown open while its options update. --}}
<div class="popover">
    <button id="{{ $name }}-filter-trigger" type="button" class="btn w-fit" data-variant="outline"
        aria-expanded="false" aria-controls="{{ $name }}-filter-popover" wire:ignore.self>
        <x-heroicon name="funnel" class="size-4" />
        <span>Filter</span>
        @if ($count > 0)
            <span class="badge" data-variant="secondary" data-filter-count="{{ $count }}">{{ $count }}</span>
        @endif
    </button>
    <div id="{{ $name }}-filter-popover" {{ $attributes->class(['max-w-[calc(100vw-2rem)]']) }} data-popover data-align="end"
        aria-hidden="true" inert wire:ignore.self>
        <form class="flex flex-col gap-3" wire:submit.prevent="{{ $apply }}">
            {{ $slot }}

            <button type="submit" class="btn w-full" data-variant="primary"
                onclick="this.closest('.popover')?.querySelector(':scope > button')?.click()">
                <x-heroicon name="funnel" class="size-4" />
                <span>Terapkan filter</span>
            </button>

            @if ($count > 0)
                <button type="button" class="btn w-full" data-variant="ghost" wire:click="{{ $reset }}">
                    <x-heroicon name="arrow-path" class="size-4" />
                    <span>Atur ulang filter</span>
                </button>
            @endif
        </form>
    </div>
</div>
