@props(['name', 'columns'])

{{-- columns: key => [label, display classes]. Bind to `cols` in an ancestor x-data. --}}
<div class="popover hidden sm:block">
    <button id="{{ $name }}-columns-trigger" type="button" class="btn w-fit" data-variant="outline"
        aria-expanded="false" aria-controls="{{ $name }}-columns-popover" wire:ignore.self>
        <x-heroicon name="view-columns" class="size-4" />
        <span>Kolom</span>
    </button>
    <div id="{{ $name }}-columns-popover" class="w-48" data-popover data-align="end" aria-hidden="true" inert wire:ignore.self>
        <div class="flex flex-col gap-2" role="group" aria-label="Kolom yang ditampilkan">
            @foreach ($columns as $column => [$label, $display])
                <label class="{{ $display }} items-center gap-2 text-sm">
                    <input type="checkbox" x-model="cols.{{ $column }}">
                    <span>{{ $label }}</span>
                </label>
            @endforeach
        </div>
    </div>
</div>
