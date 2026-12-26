@props(['notification'])

@php
    $isUnread = ! $notification['is_read'];
@endphp

<div {{ $attributes->class([
    'group flex items-start gap-3 px-4 py-3 transition-colors hover:bg-muted/30',
]) }}>
    <button type="button" class="flex min-w-0 flex-1 items-start gap-3 cursor-pointer text-left"
        wire:click="open({{ $notification['id'] }})">
        <span class="relative mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-full bg-muted text-muted-foreground">
            <x-heroicon name="bell" class="size-4" />
            @if ($isUnread)
                <span class="absolute right-0 top-0 size-2 rounded-full bg-primary ring-2 ring-card" role="img" aria-label="Belum dibaca"></span>
            @endif
        </span>

        <span class="block min-w-0 flex-1 space-y-0.5">
            <span @class(['block break-words text-sm leading-snug', 'font-semibold' => $isUnread])>
                {{ $notification['subject'] ?: 'Notifikasi' }}
            </span>
            <span class="block break-all text-xs text-muted-foreground">{{ $notification['recipient_email'] }}</span>
            <span class="block text-xs text-muted-foreground" title="{{ $notification['sent_at'] }}">{{ $notification['sent_ago'] }}</span>
        </span>
    </button>

    <div class="flex shrink-0 items-center gap-0.5 pt-0.5">
        @if ($isUnread)
            <button type="button" class="btn opacity-70 hover:opacity-100" data-variant="ghost" data-size="icon-sm"
                aria-label="Tandai notifikasi dibaca" title="Tandai dibaca" wire:click="markAsRead({{ $notification['id'] }})">
                <x-heroicon name="check" class="size-4" />
            </button>
        @endif
        <button type="button" class="btn text-muted-foreground opacity-70 hover:text-destructive hover:opacity-100" data-variant="ghost" data-size="icon-sm"
            aria-label="Hapus notifikasi" title="Hapus notifikasi" x-on:click="$dispatch('confirm-delete', { title: 'Konfirmasi hapus', label: 'Hapus', message: @js('Hapus notifikasi ini?'), action: () => $wire.clearLog({{ $notification['id'] }}) })">
            <x-heroicon name="trash" class="size-4" />
        </button>
    </div>
</div>
