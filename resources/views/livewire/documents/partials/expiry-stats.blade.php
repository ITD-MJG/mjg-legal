<section class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-5" role="group" aria-label="Filter berdasarkan kedaluwarsa">
    @foreach ([
        ['Total dokumen', 'all', 'statTotal', null, 'M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 0 1-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 0 1 1.5.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-4.46-3.243-8.161-7.5-8.876a9.06 9.06 0 0 0-1.5-.124H9.375c-.621 0-1.125.504-1.125 1.125v3.5m7.5 10.375H9.375a1.125 1.125 0 0 1-1.125-1.125v-9.25m12 6.625v-1.875a3.375 3.375 0 0 0-3.375-3.375h-1.5a1.125 1.125 0 0 1-1.125-1.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H9.75', null],
        ['Aman', 'safe', 'statSafe', 'bg-[color-mix(in_oklab,var(--color-green-400)_17%,var(--card))] hover:bg-[color-mix(in_oklab,var(--color-green-400)_22%,var(--card))] dark:bg-[color-mix(in_oklab,var(--color-green-700)_27%,var(--card))] dark:hover:brightness-110 dark:[&_.text-muted-foreground]:text-white/85', 'M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z', '> H-90 atau tanpa batas'],
        ['Tenggat', 'deadline', 'statDeadline', 'bg-[color-mix(in_oklab,var(--color-yellow-300)_17%,var(--card))] hover:bg-[color-mix(in_oklab,var(--color-yellow-300)_22%,var(--card))] dark:bg-[color-mix(in_oklab,var(--color-yellow-700)_27%,var(--card))] dark:hover:brightness-110 dark:[&_.text-muted-foreground]:text-white/85', 'M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z', 'H-90 s.d. H-15'],
        ['Mendesak', 'urgent', 'statUrgent', 'bg-[color-mix(in_oklab,var(--color-orange-400)_26%,var(--card))] hover:bg-[color-mix(in_oklab,var(--color-orange-400)_31%,var(--card))] dark:bg-[color-mix(in_oklab,var(--color-orange-700)_27%,var(--card))] dark:hover:brightness-110 dark:[&_.text-muted-foreground]:text-white/85', 'M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z', 'H-14 s.d. H-0'],
        ['Kedaluwarsa', 'expired', 'statExpired', 'bg-[color-mix(in_oklab,var(--color-rose-500)_19%,var(--card))] hover:bg-[color-mix(in_oklab,var(--color-rose-500)_23%,var(--card))] dark:bg-[color-mix(in_oklab,var(--color-rose-800)_27%,var(--card))] dark:hover:brightness-110 dark:[&_.text-muted-foreground]:text-white/85', 'm9.75 9.75 4.5 4.5m0-4.5-4.5 4.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z', '< H-0'],
    ] as [$label, $band, $key, $fill, $icon, $hint])
        <button type="button" wire:click="filterByExpiry('{{ $band }}')" aria-pressed="{{ $status === $band ? 'true' : 'false' }}"
            class="flex min-w-0 items-start justify-between gap-3 rounded-xl border border-border px-4 py-3 text-left text-foreground transition-colors focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:outline-none {{ $fill ?? 'bg-card hover:bg-muted' }} {{ $status === $band ? 'ring-2 ring-primary' : '' }}">
            <span class="min-w-0">
                <span class="block text-sm font-medium text-foreground">
                    {{ $label }}
                </span>
                <span class="mt-1 block text-2xl font-semibold tracking-tight tabular-nums">{{ $stats[$key] ?? 0 }}</span>
                @if ($hint)
                    <span class="mt-0.5 block text-xs text-foreground/80">{{ $hint }}</span>
                @endif
            </span>
            <span class="flex size-10 shrink-0 self-center items-center justify-center rounded-lg border border-foreground/40 text-foreground">
                <svg class="size-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}" /></svg>
            </span>
        </button>
    @endforeach
</section>
