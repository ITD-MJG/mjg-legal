@props(['notification'])

@php
    $isUnread = ! $notification['is_read'];
@endphp

<div {{ $attributes->class([
    'group flex items-start gap-3 px-4 py-3 transition-colors',
    'bg-primary/5 hover:bg-primary/10' => $isUnread,
    'hover:bg-muted/30' => ! $isUnread,
]) }}>
    <button type="button" class="flex min-w-0 flex-1 items-start gap-3 cursor-pointer text-left"
        wire:click="open({{ $notification['id'] }})">
        <span @class([
            'relative mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-full',
            'bg-primary/10 text-primary' => $isUnread,
            'bg-muted text-muted-foreground' => ! $isUnread,
        ])>
            <x-heroicon name="bell" class="size-4" />
            @if ($isUnread)
                <span class="absolute right-0 top-0 size-2 rounded-full bg-primary ring-2 ring-card" aria-hidden="true"></span>
            @endif
        </span>

        <span class="block min-w-0 flex-1 space-y-0.5">
            <span @class(['block break-words text-sm leading-snug', 'font-medium' => $isUnread, 'text-muted-foreground' => ! $isUnread])>
                {{ $notification['subject'] ?: 'Notification' }}
            </span>
            <span class="block break-all text-xs text-muted-foreground">{{ $notification['recipient_email'] }}</span>
            <span class="block text-xs text-muted-foreground" title="{{ $notification['sent_at'] }}">{{ $notification['sent_ago'] }}</span>
        </span>
    </button>

    <div class="flex shrink-0 items-center gap-0.5 pt-0.5">
        @if ($isUnread)
            <button type="button" class="btn opacity-70 hover:opacity-100" data-variant="ghost" data-size="icon-sm"
                aria-label="Mark notification as read" title="Mark as read" wire:click="markAsRead({{ $notification['id'] }})">
                <x-heroicon name="check" class="size-4" />
            </button>
        @endif
        <button type="button" class="btn text-muted-foreground opacity-70 hover:text-destructive hover:opacity-100" data-variant="ghost" data-size="icon-sm"
            aria-label="Clear notification" title="Clear notification" x-on:click="$dispatch('confirm-delete', { title: 'Confirm Clear', label: 'Clear', message: @js('Clear this notification?'), action: () => $wire.clearLog({{ $notification['id'] }}) })">
            <x-heroicon name="trash" class="size-4" />
        </button>
    </div>
</div>
