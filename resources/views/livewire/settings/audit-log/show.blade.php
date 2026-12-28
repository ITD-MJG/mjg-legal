<div class="space-y-5">
    @if ($allowed)
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="space-y-1">
                <div class="text-xs text-muted-foreground">
                    <a href="{{ route('settings.audit-log.index') }}" class="underline-offset-2 hover:underline">Log Audit</a>
                    <span> / #{{ $activity->id }}</span>
                </div>
                <h1 class="text-2xl font-semibold tracking-tight break-words">{{ $activity->description }}</h1>
                <p class="text-sm text-muted-foreground">
                    {{ \App\Support\Audit::SUBJECTS[$activity->subject_type] ?? class_basename((string) $activity->subject_type) }}
                    {{ mb_strtolower(\App\Support\Audit::EVENTS[$activity->event] ?? (string) $activity->event) }}
                    oleh {{ $activity->causer?->nama_lengkap ?? $activity->properties?->get('causer') ?? 'Sistem' }}
                    &middot; {{ $activity->created_at->format('d/m/Y H:i:s') }}
                </p>
            </div>
            <a href="{{ route('settings.audit-log.index') }}" class="btn" data-variant="outline">Kembali ke Log Audit</a>
        </div>

        <section class="card gap-0 overflow-hidden py-0">
            <header class="border-b px-4 py-3 md:px-5">
                <h2 class="text-sm font-semibold">Perubahan</h2>
            </header>
            <div class="overflow-x-auto rounded-b-xl px-0">
                <div class="table-container">
                    <table class="table w-full min-w-[560px] text-sm">
                        <thead class="bg-muted/40 text-xs text-muted-foreground">
                            <tr class="border-b text-left hover:bg-transparent">
                                <th class="w-[200px] px-4 py-3 font-medium md:px-5">Kolom</th>
                                <th class="p-3 font-medium">Sebelum</th>
                                <th class="p-3 font-medium">Sesudah</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($rows as $field => [$before, $after])
                                <tr wire:key="field-{{ $field }}" class="border-b align-top last:border-0 hover:bg-muted/30">
                                    <td class="px-4 py-3 font-medium md:px-5">{{ $field }}</td>
                                    <td class="whitespace-normal p-3 break-all">{{ $before }}</td>
                                    <td class="whitespace-normal p-3 break-all">{{ $after }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="p-8 text-center text-muted-foreground">Tidak ada rincian perubahan.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    @endif
</div>
