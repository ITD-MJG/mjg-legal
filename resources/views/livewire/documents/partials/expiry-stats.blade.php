<section class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-5" role="group" aria-label="Filter berdasarkan kedaluwarsa">
    @foreach ([
        ['Total dokumen', 'ALL', 'statTotal'],
        ['Aman', 'SAFE', 'statSafe'],
        ['Tenggat', 'DEADLINE_ALL', 'statDeadline'],
        ['Mendesak', 'URGENT', 'statUrgent'],
        ['Kedaluwarsa', 'EXPIRED', 'statExpired'],
    ] as [$label, $band, $key])
        <button type="button" wire:click="filterByExpiry('{{ $band }}')" aria-pressed="{{ $status === $band ? 'true' : 'false' }}"
            class="min-w-0 rounded-xl border border-border bg-card px-4 py-3 text-left text-foreground transition-colors hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:outline-none {{ $status === $band ? 'ring-2 ring-primary' : '' }}">
            <span class="block text-sm font-medium text-muted-foreground">{{ $label }}</span>
            <span class="mt-1 block text-2xl font-semibold tracking-tight tabular-nums">{{ $stats[$key] ?? 0 }}</span>
        </button>
    @endforeach
</section>
