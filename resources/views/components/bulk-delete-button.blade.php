@props(['count', 'noun', 'warning' => ''])

@if ($count)
    <button
        type="button"
        class="btn"
        data-variant="destructive"
        data-size="sm"
        x-on:click="$dispatch('confirm-delete', { message: @js(trim("Hapus {$count} {$noun} terpilih? {$warning}").' Tindakan ini tidak dapat dibatalkan.'), action: () => $wire.bulkDelete() })"
    >
        Hapus terpilih ({{ $count }})
    </button>
@endif
