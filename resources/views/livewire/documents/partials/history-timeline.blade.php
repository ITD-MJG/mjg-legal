<div class="overflow-x-auto">
    <div class="table-container">
        <table class="table w-full text-sm">
            <thead>
                <tr class="border-b text-left">
                    <th class="p-2">Tanggal</th>
                    <th class="p-2">Oleh</th>
                    <th class="p-2">Aksi</th>
                    <th class="p-2">Catatan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($histories as $history)
                    <tr wire:key="history-{{ $history['id'] ?? $loop->index }}" class="border-b align-top">
                        <td class="p-2">{{ app(\App\Services\Agreements\DateFormatter::class)->format(($history['tanggal_input'] ?? '') ?: ($history['created_at'] ?? null)) }}</td>
                        <td class="p-2">{{ $history['kode_singkatan'] ?? '' }}</td>
                        <td class="p-2">{{ \App\Enums\HistoryAction::tryFrom($history['aksi'] ?? '')?->label() ?? $history['aksi'] ?? '' }}</td>
                        <td class="p-2 whitespace-pre-wrap">{{ $history['catatan'] ?? '' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="p-4 text-center text-muted-foreground">Belum ada riwayat.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
