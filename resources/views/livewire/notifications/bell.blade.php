<div class="dropdown-menu inline-flex" id="notification-bell">
    <button
        type="button"
        id="notification-bell-trigger"
        class="btn relative"
        data-variant="ghost"
        data-size="icon-lg"
        aria-label="Notifications"
        data-tooltip="Notifications"
        data-side="bottom"
        data-align="end"
        aria-haspopup="menu"
        aria-controls="notification-bell-menu"
        aria-expanded="false"
        wire:ignore.self
    >
        <x-heroicon name="bell" class="size-5" />
        @if ($unreadCount > 0)
            <span class="pointer-events-none absolute right-0 top-0 flex size-4 items-center justify-center rounded-full bg-destructive text-[10px] font-semibold leading-none text-white" aria-hidden="true">
                {{ $unreadCount > 9 ? '9+' : $unreadCount }}
            </span>
        @endif
    </button>
    <div
        id="notification-bell-popover"
        class="flex max-h-[min(32rem,calc(100vh-6rem))] w-96 max-w-[calc(100vw-2rem)] flex-col overflow-hidden! p-0!"
        data-popover
        data-align="end"
        aria-hidden="true"
        wire:ignore.self
    >
        <div role="menu" id="notification-bell-menu" class="flex min-h-0 flex-1 flex-col" aria-labelledby="notification-bell-trigger">
            <div class="shrink-0 border-b border-border">
                <div class="flex items-center justify-between gap-2 px-4 pb-1.5 pt-3">
                    <span class="text-sm font-semibold">Notifications</span>
                    @if ($unreadCount > 0)
                        <span class="text-xs font-medium text-muted-foreground">{{ $unreadCount }} unread</span>
                    @endif
                </div>
                <div class="flex items-center gap-1 px-2 pb-2">
                    <button type="button" class="btn flex-1 justify-center whitespace-nowrap" data-variant="ghost" data-size="sm"
                        wire:click="markAllAsRead" @disabled($unreadCount === 0)>
                        <x-heroicon name="check" class="size-4" />
                        <span>Mark all as read</span>
                    </button>
                    <button type="button" class="btn flex-1 justify-center whitespace-nowrap" data-variant="ghost" data-size="sm"
                        x-on:click="$dispatch('confirm-delete', { title: 'Confirm Clear', label: 'Clear', message: @js('Clear all notifications?'), action: () => $wire.clearAll() })" @disabled($notificationCount === 0)>
                        <x-heroicon name="trash" class="size-4" />
                        <span>Clear notifications</span>
                    </button>
                </div>
            </div>

            @if (count($notifications) === 0)
                <div class="flex flex-col items-center gap-2 px-4 py-10 text-center">
                    <span class="flex size-10 items-center justify-center rounded-full bg-muted text-muted-foreground">
                        <x-heroicon name="bell" class="size-5" />
                    </span>
                    <p class="text-sm font-medium">No new notifications</p>
                    <p class="text-xs text-muted-foreground">You're all caught up.</p>
                </div>
            @else
                <div class="min-h-0 flex-1 divide-y divide-border overflow-y-auto">
                    @foreach ($notifications as $notification)
                        <x-notification-item :notification="$notification" wire:key="bell-notification-{{ $notification['id'] }}" />
                    @endforeach
                </div>
            @endif

            <a href="{{ route('notifications.all') }}" role="menuitem"
                class="flex shrink-0 items-center justify-center gap-2 border-t border-border bg-muted/30 px-4 py-2.5 text-sm font-medium text-primary transition-colors hover:bg-muted">
                <span>View all notifications</span>
                <x-heroicon name="arrow-right" class="size-4" />
            </a>
        </div>
    </div>
</div>
