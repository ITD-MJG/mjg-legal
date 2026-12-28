@props(['ids', 'selected'])

@php
    $all = $ids !== [] && count($selected) === count($ids);
@endphp

<input
    type="checkbox"
    aria-label="Pilih semua"
    wire:key="select-all-{{ (int) $all }}"
    x-on:change="$wire.toggleSelectAll(@js($ids))"
    @checked($all)
    @disabled($ids === [])
>
