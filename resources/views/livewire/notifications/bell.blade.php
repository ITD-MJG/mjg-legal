<div class="popover" id="notification-bell">
    <button
        type="button"
        id="notification-bell-trigger"
        class="btn relative"
        data-variant="ghost"
        data-size="icon-sm"
        data-tooltip="Notifications"
        data-side="bottom"
        data-align="end"
        aria-label="Notifications"
        title="Notifications"
        aria-haspopup="true"
        aria-controls="notification-bell-popover"
        aria-expanded="false"
        wire:ignore.self
    >
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4" aria-hidden="true"><path d="M10.268 21a2 2 0 0 0 3.464 0" /><path d="M3.262 15.326A1 1 0 0 0 4 17h16a1 1 0 0 0 .74-1.673C19.41 13.956 18 12.499 18 8A6 6 0 0 0 6 8c0 4.499-1.41 5.956-2.738 7.326" /></svg>
        @if ($unreadCount > 0)
            <span class="pointer-events-none absolute -top-1 -right-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-destructive px-1 text-[10px] leading-none font-medium text-white">{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>
        @endif
    </button>

    <div
        id="notification-bell-popover"
        data-popover
        data-side="bottom"
        data-align="end"
        aria-hidden="true"
        inert
        wire:ignore.self
        class="w-80 max-w-[calc(100vw-2rem)] gap-0! p-0!"
    >
        <header class="flex flex-wrap items-center justify-between gap-2 border-b px-3 py-2.5">
            <h2 class="text-sm font-medium">Notifications</h2>
            <div class="flex items-center gap-1">
                <button
                    type="button"
                    class="btn"
                    data-variant="outline"
                    data-size="sm"
                    wire:click="markAllAsRead"
                    @disabled($unreadCount === 0)
                >Mark as Read</button>
                <button
                    type="button"
                    class="btn"
                    data-variant="outline"
                    data-size="sm"
                    wire:click="clearAll"
                    wire:confirm="Clear all notifications?"
                    @disabled($notificationCount === 0)
                >Clear All</button>
            </div>
        </header>

        <div class="max-h-96 divide-y overflow-y-auto">
            @forelse ($notifications as $log)
                <div wire:key="bell-notification-{{ $log['id'] }}" class="flex items-start gap-2 px-3 py-2.5 {{ $log['is_read'] ? '' : 'bg-muted/40' }}">
                    <span class="mt-1.5 size-2 shrink-0 rounded-full {{ $log['is_read'] ? 'bg-transparent' : 'bg-primary' }}" aria-hidden="true"></span>
                    <div class="min-w-0 flex-1">
                        <div class="truncate text-sm font-medium">{{ $log['subject'] ?: 'Notification' }}</div>
                        <div class="truncate text-xs text-muted-foreground">{{ $log['recipient_email'] }}</div>
                        <div class="mt-0.5 text-xs text-muted-foreground">{{ $log['sent_at'] }}</div>
                        <div class="mt-2 flex flex-wrap gap-1">
                            <button
                                type="button"
                                class="btn"
                                data-variant="outline"
                                data-size="sm"
                                wire:click="markAsRead({{ $log['id'] }})"
                                @disabled($log['is_read'])
                            >Mark as Read</button>
                            <button
                                type="button"
                                class="btn"
                                data-variant="destructive"
                                data-size="sm"
                                wire:click="clearLog({{ $log['id'] }})"
                                wire:confirm="Clear this notification?"
                            >Clear</button>
                        </div>
                    </div>
                </div>
            @empty
                <div class="p-6 text-center text-sm text-muted-foreground">No notifications.</div>
            @endforelse
        </div>

        <footer class="border-t p-2">
            <a href="{{ route('notifications.index') }}" class="btn w-full" data-variant="ghost" data-size="sm">View all notifications</a>
        </footer>
    </div>
</div>
