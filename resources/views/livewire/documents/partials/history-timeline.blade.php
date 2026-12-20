<div class="overflow-x-auto">
    <div class="table-container">
        <table class="table w-full text-sm">
            <thead>
                <tr class="border-b text-left">
                    <th class="p-2">Date</th>
                    <th class="p-2">By</th>
                    <th class="p-2">Action</th>
                    <th class="p-2">Note</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($histories as $history)
                    <tr wire:key="history-{{ $history['id'] ?? $loop->index }}" class="border-b align-top">
                        <td class="p-2">{{ ($history['tanggal_input'] ?? '') !== '' ? $history['tanggal_input'] : ($history['created_at'] ?? '') }}</td>
                        <td class="p-2">{{ $history['kode_singkatan'] ?? '' }}</td>
                        <td class="p-2">{{ $history['aksi'] ?? '' }}</td>
                        <td class="p-2 whitespace-pre-wrap">{{ $history['catatan'] ?? '' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="p-4 text-center text-muted-foreground">No history yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
