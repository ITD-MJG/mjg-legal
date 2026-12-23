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
            <div class="grid grid-cols-2 gap-px border-t bg-border px-0 md:grid-cols-5">
                <div class="bg-primary/5 p-4 dark:bg-primary/10">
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
                <div class="bg-emerald-50 p-4 dark:bg-emerald-950/25">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex items-baseline gap-2">
                                <span class="text-xs font-medium text-muted-foreground">Safe</span>
                                <span class="text-xs tabular-nums text-muted-foreground">{{ $stats['pctSafe'] ?? 0 }}%</span>
                            </div>
                            <div class="mt-2 text-3xl font-semibold tabular-nums">{{ $stats['statSafe'] ?? 0 }}</div>
                        </div>
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-lg border bg-background/70 dark:bg-background/30 text-emerald-600 dark:text-emerald-400">
                            <x-heroicon name="shield-check" class="size-5" />
                        </span>
                    </div>
                    <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-muted" aria-hidden="true">
                        <div class="h-full rounded-full bg-emerald-500" style="width: {{ min(100, max(0, (int) ($stats['pctSafe'] ?? 0))) }}%"></div>
                    </div>
                </div>
                <div class="bg-amber-50 p-4 dark:bg-amber-950/25">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex items-baseline gap-2">
                                <span class="text-xs font-medium text-muted-foreground">Deadline</span>
                                <span class="text-xs tabular-nums text-muted-foreground">{{ $stats['pctDeadline'] ?? 0 }}%</span>
                            </div>
                            <div class="mt-2 text-3xl font-semibold tabular-nums">{{ $stats['statDeadline'] ?? 0 }}</div>
                        </div>
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-lg border bg-background/70 dark:bg-background/30 text-amber-600 dark:text-amber-400">
                            <x-heroicon name="calendar-days" class="size-5" />
                        </span>
                    </div>
                    <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-muted" aria-hidden="true">
                        <div class="h-full rounded-full bg-amber-500" style="width: {{ min(100, max(0, (int) ($stats['pctDeadline'] ?? 0))) }}%"></div>
                    </div>
                </div>
                <div class="bg-orange-50 p-4 dark:bg-orange-950/25">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex items-baseline gap-2">
                                <span class="text-xs font-medium text-muted-foreground">Urgent</span>
                                <span class="text-xs tabular-nums text-muted-foreground">{{ $stats['pctUrgent'] ?? 0 }}%</span>
                            </div>
                            <div class="mt-2 text-3xl font-semibold tabular-nums">{{ $stats['statUrgent'] ?? 0 }}</div>
                        </div>
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-lg border bg-background/70 dark:bg-background/30 text-orange-600 dark:text-orange-400">
                            <x-heroicon name="exclamation-triangle" class="size-5" />
                        </span>
                    </div>
                    <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-muted" aria-hidden="true">
                        <div class="h-full rounded-full bg-orange-500" style="width: {{ min(100, max(0, (int) ($stats['pctUrgent'] ?? 0))) }}%"></div>
                    </div>
                </div>
                <div class="col-span-2 bg-red-50 p-4 md:col-span-1 dark:bg-red-950/25">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex items-baseline gap-2">
                                <span class="text-xs font-medium text-muted-foreground">Expired</span>
                                <span class="text-xs tabular-nums text-muted-foreground">{{ $stats['pctExpired'] ?? 0 }}%</span>
                            </div>
                            <div class="mt-2 text-3xl font-semibold tabular-nums">{{ $stats['statExpired'] ?? 0 }}</div>
                        </div>
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-lg border bg-background/70 dark:bg-background/30 text-red-600 dark:text-red-400">
                            <x-heroicon name="exclamation-circle" class="size-5" />
                        </span>
                    </div>
                    <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-muted" aria-hidden="true">
                        <div class="h-full rounded-full bg-red-500" style="width: {{ min(100, max(0, (int) ($stats['pctExpired'] ?? 0))) }}%"></div>
                    </div>
                </div>
            </div>
        @endif
    </div>
</section>
