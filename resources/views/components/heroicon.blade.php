@props(['name'])

@php
    $iconPath = resource_path("icons/heroicons/24/outline/{$name}.svg");
    $svg = is_file($iconPath) ? preg_replace('/^<svg\b/', '<svg class="size-full" width="100%" height="100%"', file_get_contents($iconPath), 1) : '';
@endphp

<span {{ $attributes->class(['inline-flex shrink-0']) }} aria-hidden="true">{!! $svg !!}</span>
