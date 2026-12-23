@php
    $tabs = [
        ['key' => 'ALL', 'label' => 'All Submission', 'description' => 'All documents in view', 'countKey' => 'countProsesAll', 'icon' => 'folder-open', 'iconClass' => 'text-primary', 'bgClass' => 'bg-primary/5 dark:bg-primary/10'],
        ['key' => 'PENGAJUAN', 'label' => 'Submission', 'description' => 'Waiting to start', 'countKey' => 'countPengajuan', 'icon' => 'clock', 'iconClass' => 'text-amber-600 dark:text-amber-400', 'bgClass' => 'bg-amber-50 dark:bg-amber-950/25'],
        ['key' => 'BERJALAN', 'label' => 'In Progress', 'description' => 'Currently being processed', 'countKey' => 'countBerjalan', 'icon' => 'arrow-path', 'iconClass' => 'text-sky-600 dark:text-sky-400', 'bgClass' => 'bg-sky-50 dark:bg-sky-950/25'],
        ['key' => 'SELESAI', 'label' => 'Completed', 'description' => 'Finished documents', 'countKey' => 'countSelesai', 'icon' => 'check-circle', 'iconClass' => 'text-emerald-600 dark:text-emerald-400', 'bgClass' => 'bg-emerald-50 dark:bg-emerald-950/25'],
    ];
    if (($counts['countCanceled'] ?? 0) > 0) {
        $tabs[] = ['key' => 'CANCELED', 'label' => 'Canceled', 'description' => 'Canceled documents', 'countKey' => 'countCanceled', 'icon' => 'x-circle', 'iconClass' => 'text-red-600 dark:text-red-400', 'bgClass' => 'bg-red-50 dark:bg-red-950/25'];
    }
@endphp

<section class="{{ $isDocumentsResource ? 'card gap-0 overflow-hidden py-0' : 'space-y-3' }}" aria-label="Process status and expiry health">
    @unless ($isDocumentsResource)
        <h2 class="text-lg font-semibold">Process Status</h2>
    @endunless
    <div class="p-0">
        <div class="{{ $isDocumentsResource ? 'p-4 md:p-5' : '' }}" role="group" aria-label="Filter by process status">
            <div class="grid w-full grid-cols-1 items-stretch justify-start gap-3 sm:grid-cols-2 {{ count($tabs) > 4 ? 'xl:grid-cols-5' : 'xl:grid-cols-4' }}">
                @foreach ($tabs as $tab)
                    @php $isActive = strtoupper($proses) === $tab['key']; @endphp
                    <button
                        type="button"
                        wire:click="setProses('{{ $tab['key'] }}')"
                        aria-pressed="{{ $isActive ? 'true' : 'false' }}"
                        class="group relative flex h-auto min-h-24 w-full flex-1 flex-col items-start justify-between gap-4 rounded-xl border border-border {{ $tab['bgClass'] }} p-4 text-left text-sm font-normal whitespace-normal text-foreground transition-all {{ $isDocumentsResource ? 'shadow-xs hover:border-primary/30' : 'hover:border-ring' }} hover:brightness-95 hover:text-foreground focus-visible:border-ring focus-visible:ring-2 focus-visible:ring-ring/40 dark:hover:brightness-110 {{ $isActive ? 'border-primary shadow-sm ring-2 ring-primary/15 dark:border-primary' : '' }}"
                    >
                        <span class="flex w-full items-start justify-between gap-3">
                            <span class="text-3xl leading-none font-semibold tracking-tight text-foreground tabular-nums">
                                {{ $counts[$tab['countKey']] ?? 0 }}
                            </span>
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-lg border transition-colors {{ $tab['iconClass'] }} {{ $isActive ? 'border-primary/20 bg-primary/10' : 'bg-background/70 dark:bg-background/30' }}">
                                <x-heroicon :name="$tab['icon']" class="size-5" />
                            </span>
                        </span>
                        <span class="min-w-0 space-y-0.5">
                            <span class="block truncate font-medium text-foreground">{{ $tab['label'] }}</span>
                            <span class="block text-xs font-normal text-muted-foreground">{{ $tab['description'] }}</span>
                        </span>
                    </button>
                @endforeach
            </div>
        </div>

        @if ($isDocumentsResource)
            <div class="grid grid-cols-2 gap-3 border-t p-4 md:grid-cols-5 md:p-5">
                <div class="rounded-xl bg-primary/5 p-4 dark:bg-primary/10">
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
                </div>
                @foreach ([
                    ['Safe', 'shield-check', 'text-emerald-600 dark:text-emerald-400', 'bg-emerald-50 dark:bg-emerald-950/25', 'bg-emerald-500'],
                    ['Deadline', 'calendar-days', 'text-amber-600 dark:text-amber-400', 'bg-amber-50 dark:bg-amber-950/25', 'bg-amber-500'],
                    ['Urgent', 'exclamation-triangle', 'text-orange-600 dark:text-orange-400', 'bg-orange-50 dark:bg-orange-950/25', 'bg-orange-500'],
                    ['Expired', 'exclamation-circle', 'text-red-600 dark:text-red-400', 'bg-red-50 dark:bg-red-950/25', 'bg-red-500'],
                ] as [$label, $icon, $iconClass, $bgClass, $barClass])
                    <div class="flex min-h-24 flex-col justify-between gap-4 rounded-xl border border-border {{ $bgClass }} p-4 shadow-xs {{ $loop->last ? 'col-span-2 md:col-span-1' : '' }}">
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
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>
