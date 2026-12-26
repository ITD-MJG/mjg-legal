<div class="space-y-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div class="space-y-1">
            <h1 class="text-2xl font-semibold tracking-tight">Notifikasi</h1>
        </div>
        @if ($notifications->total() > 0)
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" class="btn" data-variant="outline" wire:click="markAllAsRead" @disabled($unreadCount === 0)>
                <x-heroicon name="check" class="size-4" />
                <span>Tandai semua dibaca</span>
            </button>
            <button type="button" class="btn" data-variant="outline" x-on:click="$dispatch('confirm-delete', { title: 'Konfirmasi hapus', label: 'Hapus', message: @js('Hapus semua notifikasi?'), action: () => $wire.clearAll() })">
                <x-heroicon name="trash" class="size-4" />
                <span>Hapus notifikasi</span>
            </button>
        </div>
        @endif
    </div>

    <div class="rounded-xl border border-border bg-card text-card-foreground shadow-sm">
        @if ($notifications->total() === 0)
            <div class="flex flex-col items-center gap-2 px-4 py-12 text-center">
                <x-heroicon name="bell" class="size-8 text-muted-foreground" />
                <h2 class="text-base font-semibold">Tidak ada notifikasi</h2>
            </div>
        @else
            <div class="divide-y divide-border">
                @foreach ($notifications as $notification)
                    <x-notification-item :notification="$notification" wire:key="page-notification-{{ $notification['id'] }}" />
                @endforeach
            </div>
        @endif

        <div class="px-3 pb-3">
            <x-table-pagination :paginator="$notifications" :per-page="$perPage" />
        </div>
    </div>
</div>
