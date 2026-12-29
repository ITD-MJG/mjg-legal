<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="space-y-1">
            <h1 class="text-2xl font-semibold tracking-tight">Jenis Dokumen</h1>
        </div>
        @can('create-document-types')
            <a href="{{ route('documents.types.create') }}" class="btn">
                + Tambah jenis dokumen
            </a>
        @endcan
    </div>

    <section class="card" aria-label="Jenis dokumen">
        <section class="px-0">
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr class="text-muted-foreground text-xs">
                            <th class="px-4 py-3">Kode</th>
                            <th class="px-4 py-3">Judul</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Dokumen</th>
                            <th class="px-4 py-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($documentTypes as $documentType)
                            <tr wire:key="document-type-{{ $documentType->uuid }}" data-href="{{ route('documents.types.edit', ['documentType' => $documentType]) }}" class="cursor-pointer ">
                                <td class="px-4 py-3 font-medium"><a href="{{ route('documents.types.edit', ['documentType' => $documentType]) }}" class="underline-offset-2 hover:underline">{{ $documentType->code }}</a></td>
                                <td class="px-4 py-3 whitespace-normal">{{ $documentType->title }}</td>
                                <td class="px-4 py-3">
                                    @if ($documentType->is_active)
                                        Aktif
                                    @else
                                        <span class="badge" data-variant="outline">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 tabular-nums">{{ $documentType->agreements_count }}</td>
                                <td class="cursor-default px-4 py-3" data-no-row-click>
                                    <div class="flex items-center gap-1">
                                        @can('edit-document-types')
                                            <a href="{{ route('documents.types.edit', ['documentType' => $documentType]) }}" class="btn" data-variant="outline" data-size="sm">
                                                Ubah
                                            </a>
                                        @endcan
                                        @if (! in_array($documentType->code, $systemCodes, true))
                                            @can('delete-document-types')
                                                <button
                                                    type="button"
                                                    class="btn"
                                                    data-variant="destructive"
                                                    data-size="sm"
                                                    x-on:click="$dispatch('confirm-delete', { message: @js('Hapus jenis dokumen '.$documentType->code.'? Tindakan ini tidak dapat dibatalkan.'), action: () => $wire.delete('{{ $documentType->uuid }}') })"
                                                >
                                                    Hapus
                                                </button>
                                            @endcan
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-muted-foreground">Jenis dokumen tidak ditemukan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <x-table-pagination :paginator="$paginator" :per-page="$perPage" />
        </section>
    </section>
</div>
