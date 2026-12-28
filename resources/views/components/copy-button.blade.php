@props(['value', 'label'])

<button
    type="button"
    {{ $attributes->class('inline-flex size-6 shrink-0 cursor-pointer items-center justify-center rounded align-middle text-muted-foreground hover:bg-muted hover:text-foreground') }}
    x-data="{ copied: false }"
    x-on:click="navigator.clipboard.writeText(@js($value)).then(() => { copied = true; setTimeout(() => copied = false, 1500) })"
    title="Salin {{ $label }}"
    aria-label="Salin {{ $label }}"
>
    <x-heroicon name="document-duplicate" class="size-3.5" x-show="!copied" />
    <x-heroicon name="check" class="size-3.5 text-foreground" x-show="copied" x-cloak />
    <span class="sr-only" role="status" x-text="copied ? 'Disalin' : ''"></span>
</button>
