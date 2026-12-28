@props(['count', 'noun'])

@if ($count)
    <button
        type="button"
        class="btn"
        data-variant="destructive"
        data-size="sm"
        x-on:click="$dispatch('confirm-delete', { message: 'Hapus {{ $count }} {{ $noun }} terpilih? Tindakan ini tidak dapat dibatalkan.', action: () => $wire.bulkDelete() })"
    >
        Hapus terpilih ({{ $count }})
    </button>
@endif
