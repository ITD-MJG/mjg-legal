<div class="space-y-5">
    <div class="space-y-3">
        <a href="{{ $backUrl ?: route('documents.index') }}" class="btn w-fit print:hidden" data-variant="outline">
            <x-heroicon name="arrow-left" class="size-4" />
            <span>Back</span>
        </a>
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div class="space-y-1">
                <h1 class="text-2xl font-semibold tracking-tight">{{ ($agr['document_number'] ?? '') !== '' ? $agr['document_number'] : '(No Document Number)' }}</h1>
                <p class="text-sm text-muted-foreground">{{ $agr['document_title'] ?? '' }}</p>
            </div>
            <div class="flex gap-2 print:hidden">
                <a href="{{ route('documents.edit', ['document' => $uuid]) }}" class="btn" data-variant="outline">Edit</a>
                <button type="button" class="btn" data-variant="outline" onclick="window.print()">Print</button>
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
                <h2>Document Information</h2>
            </header>
            <section class="grid content-start gap-4 md:grid-cols-2">
                <div class="grid gap-4 md:col-span-2 md:grid-cols-3">
                    <div><div class="text-xs text-muted-foreground">Document Type</div><div class="break-words font-medium"><x-document-type-badge :label="$typeLabel ?: $docType" /></div></div>
                    <div><div class="text-xs text-muted-foreground">Company</div><div class="break-words font-medium">{{ ($agr['company_name'] ?? '') ?: '-' }}</div></div>
                    <div><div class="text-xs text-muted-foreground">Department</div><div class="break-words font-medium">{{ ($agr['department'] ?? '') ?: '-' }}</div></div>
                </div>
                <div><div class="text-xs text-muted-foreground">No. Urut Dokumen</div><div class="break-words font-medium">{{ ($agr['no_urut_dokumen'] ?? '') ?: '-' }}</div></div>
                <div><div class="text-xs text-muted-foreground">Status</div><div class="break-words font-medium"><span class="badge {{ $statusMeta['badge_class'] ?? '' }}" data-variant="outline">{{ $statusMeta['label'] ?? ($agr['status_proses'] ?? '') }}</span></div></div>
                <div class="md:col-span-2"><div class="text-xs text-muted-foreground">Document Title</div><div class="break-words font-medium">{{ ($agr['document_title'] ?? '') ?: '-' }}</div></div>
                <div class="whitespace-pre-line"><div class="text-xs text-muted-foreground">Document Number</div><div class="break-words font-medium">{{ ($agr['document_number'] ?? '') ?: '-' }}</div></div>
                <div><div class="text-xs text-muted-foreground">Issued By</div><div class="break-words font-medium">{{ ($agr['issued_by'] ?? '') ?: '-' }}</div></div>
                <div class="grid gap-4 md:col-span-2 md:grid-cols-3">
                    <div><div class="text-xs text-muted-foreground">Principal Name</div><div class="break-words font-medium">{{ ($agr['principal_name'] ?? '') ?: '-' }}</div></div>
                    <div><div class="text-xs text-muted-foreground">Customer</div><div class="break-words font-medium">{{ ($agr['customer'] ?? '') ?: '-' }}</div></div>
                    <div><div class="text-xs text-muted-foreground">Serial Number</div><div class="break-words font-medium">{{ ($agr['serial_number'] ?? '') ?: '-' }}</div></div>
                </div>
                <div class="md:col-span-2"><div class="text-xs text-muted-foreground">Product Description</div><div class="break-words font-medium">{{ ($agr['product_description'] ?? '') ?: '-' }}</div></div>
                <div>
                    <div class="text-xs text-muted-foreground">Created By</div>
                    <div class="font-medium">
                        {{ ($agr['creator_name'] ?? '') !== '' && ($agr['creator_name'] ?? null) !== null ? $agr['creator_name'] : ($agr['created_by_code'] ?? '') }}
                        @if (! empty($agr['creator_email']))
                            <span class="text-xs text-muted-foreground">({{ $agr['creator_email'] }})</span>
                        @endif
                    </div>
                </div>
                @if ($parentAgreement)
                    <div class="md:col-span-2">
                        <div class="text-xs text-muted-foreground">Parent Agreement</div>
                        <a href="{{ route('documents.show', ['document' => $parentAgreement['uuid'] ?? $parentAgreement['id']]) }}" class="underline">{{ $parentAgreement['document_number'] ?? $parentAgreement['id'] }}</a>
                    </div>
                @endif
            </section>
        </section>

        <section class="card">
            <header class="border-b pb-4">
                <h2>Validity &amp; Notes</h2>
            </header>
            <section class="grid content-start gap-4 md:grid-cols-2 xl:grid-cols-1">
                <div><div class="text-xs text-muted-foreground">Effective Date</div><div class="break-words font-medium">{{ $effFormatted }}</div></div>
                <div>
                    <div class="text-xs text-muted-foreground">Expiry Date</div>
                    <div class="font-medium">{{ $expFormatted }}</div>
                    <div class="text-xs text-muted-foreground">{{ $expInfo['label'] ?? $cleanLabel }}</div>
                </div>
                <div><div class="text-xs text-muted-foreground">Tanggal Selesai</div><div class="break-words font-medium">{{ $tanggalSelesaiInput !== '' ? $tanggalSelesaiInput : '-' }}</div></div>
                <div class="whitespace-pre-line"><div class="text-xs text-muted-foreground">Created By Log</div><div class="break-words font-medium">{{ $createdByLog !== '' ? $createdByLog : ($agr['created_by_log'] ?? '-') }}</div></div>
                <div class="md:col-span-2 xl:col-span-1">
                    <div class="text-xs text-muted-foreground">Note</div>
                    <div class="whitespace-pre-wrap break-words font-medium">{{ $note !== '' ? $note : (($agr['note'] ?? '') ?: '-') }}</div>
                </div>
                <div class="md:col-span-2 xl:col-span-1">
                    <div class="text-xs text-muted-foreground">Attachment</div>
                    @if (! empty($agr['file_attachment']))
                        <a href="/assets/uploads/{{ $agr['file_attachment'] }}" target="_blank" class="underline">Download File</a>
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

    @include('livewire.documents.partials.detail-actions')

    <section class="card">
        <header class="border-b pb-4">
            <h2>History</h2>
        </header>
        <section>
            @include('livewire.documents.partials.history-timeline', ['histories' => $histories])
        </section>
    </section>
</div>
