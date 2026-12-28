<div class="space-y-5">
    <div class="space-y-3">
        {{-- Returns to the list with the user's own filters, sort and page. --}}
        @php
            $listRoute = \App\Models\Agreement::listRouteFor($agr['doc_type'] ?? null);
        @endphp
        <a href="{{ route($listRoute) }}" class="btn w-fit print:hidden" data-variant="outline" wire:ignore
            x-data x-init="$el.href = sessionStorage.getItem('{{ str_replace('.index', '.listUrl', $listRoute) }}') || $el.href">
            <x-heroicon name="arrow-left" class="size-4" />
            <span>Kembali</span>
        </a>
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div class="space-y-1">
                <h1 class="text-2xl font-semibold tracking-tight">{{ ($agr['document_number'] ?? '') !== '' ? $agr['document_number'] : '(Tanpa nomor dokumen)' }}</h1>
                <p class="text-sm text-muted-foreground">{{ $agr['document_title'] ?? '' }}</p>
            </div>
            <div class="flex gap-2 print:hidden">
                @can(($agr['doc_type'] ?? '') === 'DRAFTING_REVIEW' ? 'edit-drafting-reviews' : 'edit-agreements')
                    <a href="{{ route('documents.edit', ['document' => $uuid]) }}" class="btn" data-variant="outline">Ubah</a>
                @endcan
                <button type="button" class="btn" data-variant="outline" onclick="window.print()">Cetak</button>
            </div>
        </div>
    </div>

    @if ($errors->any())
        <div role="alert" class="rounded-lg border border-destructive/40 bg-destructive/5 px-3 py-2 text-sm text-destructive">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="grid gap-6 xl:grid-cols-[minmax(0,3fr)_minmax(0,1fr)]">
        <section class="card">
            <header class="border-b pb-4">
                <h2>Informasi dokumen</h2>
            </header>
            <section class="grid content-start gap-4 md:grid-cols-2">
                <div class="grid gap-4 md:col-span-2 md:grid-cols-3">
                    <div><div class="text-xs text-muted-foreground">Jenis dokumen</div><div class="break-words font-medium"><x-document-type-badge :label="$typeLabel ?: $docType" /></div></div>
                    <div><div class="text-xs text-muted-foreground">Perusahaan</div><div class="break-words font-medium">{{ ($agr['company_name'] ?? '') ?: '-' }}</div></div>
                    <div><div class="text-xs text-muted-foreground">Departemen</div><div class="break-words font-medium">{{ ($agr['department'] ?? '') ?: '-' }}</div></div>
                </div>
                <div><div class="text-xs text-muted-foreground">No. urut dokumen</div><div class="break-words font-medium">{{ ($agr['no_urut_dokumen'] ?? '') ?: '-' }}</div></div>
                <div><div class="text-xs text-muted-foreground">Status</div><div class="break-words font-medium"><span class="badge {{ $statusMeta['badge_class'] ?? '' }}" data-variant="outline">{{ $statusMeta['label'] ?? ($agr['status_proses'] ?? '') }}</span></div></div>
                <div class="md:col-span-2"><div class="text-xs text-muted-foreground">Judul dokumen</div><div class="break-words font-medium">{{ ($agr['document_title'] ?? '') ?: '-' }}</div></div>
                <div class="whitespace-pre-line"><div class="text-xs text-muted-foreground">Nomor dokumen</div><div class="break-words font-medium">{{ ($agr['document_number'] ?? '') ?: '-' }}</div></div>
                <div><div class="text-xs text-muted-foreground">Diterbitkan oleh</div><div class="break-words font-medium">{{ ($agr['issued_by'] ?? '') ?: '-' }}</div></div>
                <div class="grid gap-4 md:col-span-2 md:grid-cols-3">
                    <div><div class="text-xs text-muted-foreground">Nama principal</div><div class="break-words font-medium">{{ ($agr['principal_name'] ?? '') ?: '-' }}</div></div>
                    <div><div class="text-xs text-muted-foreground">Pelanggan</div><div class="break-words font-medium">{{ ($agr['customer'] ?? '') ?: '-' }}</div></div>
                    <div><div class="text-xs text-muted-foreground">Nomor seri</div><div class="break-words font-medium">{{ ($agr['serial_number'] ?? '') ?: '-' }}</div></div>
                </div>
                <div class="md:col-span-2"><div class="text-xs text-muted-foreground">Deskripsi produk</div><div class="break-words font-medium">{{ ($agr['product_description'] ?? '') ?: '-' }}</div></div>
                <div>
                    <div class="text-xs text-muted-foreground">Dibuat oleh</div>
                    <div class="font-medium">
                        {{ ($agr['creator_name'] ?? '') !== '' && ($agr['creator_name'] ?? null) !== null ? $agr['creator_name'] : ($agr['created_by_code'] ?? '') }}
                        @if (! empty($agr['creator_email']))
                            <span class="text-xs text-muted-foreground">({{ $agr['creator_email'] }})</span>
                        @endif
                    </div>
                </div>
                @if ($linkedRecord)
                    <div class="md:col-span-2">
                        <div class="text-xs text-muted-foreground">{{ $docType === 'DRAFTING_REVIEW' ? 'Dipakai di dokumen' : 'Dibuat dari log draft' }}</div>
                        <a href="{{ route('documents.show', ['document' => $linkedRecord->uuid]) }}" class="break-words font-medium underline">{{ $linkedRecord->label() }}</a>
                    </div>
                @endif
                @if ($parentAgreement)
                    <div class="md:col-span-2">
                        <div class="text-xs text-muted-foreground">Perjanjian induk</div>
                        <a href="{{ route('documents.show', ['document' => $parentAgreement['uuid'] ?? $parentAgreement['id']]) }}" class="underline">{{ $parentAgreement['document_number'] ?? $parentAgreement['id'] }}</a>
                    </div>
                @endif
            </section>
        </section>

        <section class="card">
            <header class="border-b pb-4">
                <h2>Masa berlaku &amp; catatan</h2>
            </header>
            <section class="grid content-start gap-4 md:grid-cols-2 xl:grid-cols-1">
                <div><div class="text-xs text-muted-foreground">Tanggal berlaku</div><div class="break-words font-medium">{{ $effFormatted }}</div></div>
                <div>
                    <div class="text-xs text-muted-foreground">Tanggal kedaluwarsa</div>
                    <div class="font-medium">{{ $expFormatted }}</div>
                    <div class="text-xs text-muted-foreground">{{ $expInfo['label'] ?? $cleanLabel }}</div>
                </div>
                <div><div class="text-xs text-muted-foreground">Tanggal selesai</div><div class="break-words font-medium">{{ $tanggalSelesaiInput !== '' ? app(\App\Services\Agreements\DateFormatter::class)->format($tanggalSelesaiInput) : '-' }}</div></div>
                <div class="whitespace-pre-line"><div class="text-xs text-muted-foreground">Log pembuat</div><div class="break-words font-medium">{{ $createdByLog !== '' ? $createdByLog : ($agr['created_by_log'] ?? '-') }}</div></div>
                <div class="md:col-span-2 xl:col-span-1">
                    <div class="text-xs text-muted-foreground">Catatan</div>
                    <div class="whitespace-pre-wrap break-words font-medium">{{ $note !== '' ? $note : (($agr['note'] ?? '') ?: '-') }}</div>
                </div>
                <div class="md:col-span-2 xl:col-span-1">
                    <div class="text-xs text-muted-foreground">Lampiran</div>
                    @if (! empty($agr['file_attachment']))
                        <a href="/assets/uploads/{{ $agr['file_attachment'] }}" target="_blank" class="underline">Unduh berkas</a>
                    @else
                        <div class="font-medium">-</div>
                    @endif
                </div>
            </section>
        </section>
    </div>

    @if ($docType === 'DRAFTING_REVIEW')
        @include('livewire.documents.partials.drafting-fields', ['agr' => $agr, 'fields' => $draftingFields])
    @endif

    <section class="card">
        <header class="border-b pb-4">
            <h2>Riwayat</h2>
        </header>
        <section>
            @can('view-any-agreement-histories')
                @include('livewire.documents.partials.history-timeline', ['histories' => $histories])
            @endcan
        </section>
    </section>
</div>
