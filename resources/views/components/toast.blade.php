@props(['toast'])

@php
    $category = in_array(($toast['category'] ?? 'info'), ['success', 'error', 'warning', 'info'], true)
        ? $toast['category']
        : 'info';
    $title = $toast['title'] ?? null;
    $description = $toast['description'] ?? '';
    $icon = ['success' => 'check', 'error' => 'exclamation-circle', 'warning' => 'exclamation-triangle', 'info' => 'information-circle'][$category];
    // Generic titles repeat what the icon and color already say.
    $showTitle = filled($title) && ! in_array($title, ['Berhasil', 'Gagal', 'Peringatan', 'Informasi'], true);
@endphp

<li class="toast" data-category="{{ $category }}" data-duration="5000">
    <div class="toast-content" role="{{ $category === 'error' ? 'alert' : 'status' }}" aria-atomic="true">
        <x-heroicon :name="$icon" class="size-4" />
        <section>
            @if ($showTitle)
                <h2>{{ $title }}</h2>
            @endif
            @if ($description !== '')
                <p>{{ $description }}</p>
            @endif
        </section>
    </div>
</li>
