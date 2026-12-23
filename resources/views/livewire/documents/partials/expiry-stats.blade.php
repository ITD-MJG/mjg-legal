<section class="card gap-0 overflow-hidden py-0" aria-label="Expiry health">
        <div class="grid grid-cols-2 gap-3 p-4 md:grid-cols-5 md:p-5" role="group" aria-label="Filter by expiry">
            <button type="button" wire:click="filterByExpiry('ALL')" aria-pressed="{{ $status === 'ALL' ? 'true' : 'false' }}"
                class="rounded-xl bg-primary/5 p-4 dark:bg-primary/10 text-left text-foreground transition-all hover:brightness-95 focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:outline-none dark:hover:brightness-110 {{ $status === 'ALL' ? 'ring-2 ring-primary' : '' }}">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="text-xs font-medium text-muted-foreground">Total documents</div>
                        <div class="mt-2 text-3xl font-semibold tabular-nums">{{ $stats['statTotal'] ?? 0 }}</div>
                    </div>
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-lg border bg-background/70 dark:bg-background/30 text-primary">
                        <x-heroicon name="document-text" class="size-5" />
                    </span>
                </div>
                <div class="mt-2 text-xs text-muted-foreground">Visible in this view</div>
            </button>
            @foreach ([
                ['Safe', 'SAFE', 'shield-check', 'text-emerald-600 dark:text-emerald-400', 'bg-emerald-50 dark:bg-emerald-950/25', 'bg-emerald-500'],
                ['Deadline', 'DEADLINE_ALL', 'calendar-days', 'text-amber-600 dark:text-amber-400', 'bg-amber-50 dark:bg-amber-950/25', 'bg-amber-500'],
                ['Urgent', 'URGENT', 'exclamation-triangle', 'text-orange-600 dark:text-orange-400', 'bg-orange-50 dark:bg-orange-950/25', 'bg-orange-500'],
                ['Expired', 'EXPIRED', 'exclamation-circle', 'text-red-600 dark:text-red-400', 'bg-red-50 dark:bg-red-950/25', 'bg-red-500'],
            ] as [$label, $band, $icon, $iconClass, $bgClass, $barClass])
                <button type="button" wire:click="filterByExpiry('{{ $band }}')" aria-pressed="{{ $status === $band ? 'true' : 'false' }}"
                    class="flex min-h-24 flex-col justify-between gap-4 rounded-xl border border-border {{ $bgClass }} p-4 shadow-xs text-left text-foreground transition-all hover:brightness-95 focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:outline-none dark:hover:brightness-110 {{ $loop->last ? 'col-span-2 md:col-span-1' : '' }} {{ $status === $band ? 'ring-2 ring-primary' : '' }}">
                    <div class="flex items-start justify-between gap-3">
                        <span class="text-3xl leading-none font-semibold tracking-tight tabular-nums">{{ $stats['stat'.$label] ?? 0 }}</span>
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-lg border bg-background/70 dark:bg-background/30 {{ $iconClass }}">
                            <x-heroicon :name="$icon" class="size-5" />
                        </span>
                    </div>
                    <div class="space-y-2">
                        <div class="flex items-baseline justify-between gap-2">
                            <span class="text-sm font-medium">{{ $label }}</span>
                            <span class="text-xs tabular-nums text-muted-foreground">{{ $stats['pct'.$label] ?? 0 }}%</span>
                        </div>
                        <div class="h-1.5 overflow-hidden rounded-full bg-muted" aria-hidden="true">
                            <div class="h-full rounded-full {{ $barClass }}" style="width: {{ min(100, max(0, (int) ($stats['pct'.$label] ?? 0))) }}%"></div>
                        </div>
                    </div>
                </button>
            @endforeach
        </div>
</section>
