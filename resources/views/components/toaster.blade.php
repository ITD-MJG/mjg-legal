@props(['toasts' => null])

@php
    $items = $toasts ?? session('toasts', []);
    if (! is_array($items)) {
        $items = [];
    }
@endphp

<ol id="toaster" class="toaster" role="list" aria-label="Notifications" data-align="center">
    @foreach ($items as $toast)
        @if (is_array($toast))
            <x-toast :toast="$toast" />
        @endif
    @endforeach
</ol>
