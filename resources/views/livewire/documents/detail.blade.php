<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <h1 class="text-2xl font-semibold">{{ ($agr['document_number'] ?? '') !== '' ? $agr['document_number'] : '(No Document Number)' }}</h1>
            <p class="text-sm text-muted-foreground">{{ $agr['document_title'] ?? '' }}</p>
        </div>
        <div class="flex gap-2 print:hidden">
            <a href="{{ $backUrl ?: route('documents.index') }}" class="btn" data-variant="outline">Back</a>
            <a href="{{ route('documents.edit', ['document' => $uuid]) }}" class="btn" data-variant="outline">Edit</a>
            <button type="button" class="btn" data-variant="outline" onclick="window.print()">Print</button>
        </div>
    </div>

    @if ($errors->any())
        <div role="alert" class="rounded-lg border border-destructive/40 bg-destructive/5 px-3 py-2 text-sm text-destructive">
            {{ $errors->first() }}
        </div>
    @endif

    <section class="card">
        <header class="border-b pb-4">
            <h2>Document Detail</h2>
        </header>
        <section class="grid gap-4 md:grid-cols-2">
            <div>
                <div class="text-xs text-muted-foreground">Document Type</div>
                <div class="font-medium">{{ $typeLabel ?: $docType }}</div>
                <div class="mt-1"><x-document-type-badge :label="$typeLabel ?: $docType" /></div>
            </div>
            <div>
                <div class="text-xs text-muted-foreground">Status</div>
                <div>
                    <span class="badge {{ $statusMeta['badge_class'] ?? '' }}" data-variant="outline">{{ $statusMeta['label'] ?? ($agr['status_proses'] ?? '') }}</span>
                </div>
            </div>
            <div><div class="text-xs text-muted-foreground">Department</div><div class="font-medium">{{ $agr['department'] ?? '' }}</div></div>
            <div><div class="text-xs text-muted-foreground">No. Urut Dokumen</div><div class="font-medium">{{ $agr['no_urut_dokumen'] ?? '' }}</div></div>
            <div><div class="text-xs text-muted-foreground">Company</div><div class="font-medium">{{ $agr['company_name'] ?? '' }}</div></div>
            <div><div class="text-xs text-muted-foreground">Customer</div><div class="font-medium">{{ $agr['customer'] ?? '' }}</div></div>
            <div><div class="text-xs text-muted-foreground">Issued By</div><div class="font-medium">{{ $agr['issued_by'] ?? '' }}</div></div>
            <div><div class="text-xs text-muted-foreground">Principal Name</div><div class="font-medium">{{ $agr['principal_name'] ?? '' }}</div></div>
            <div class="md:col-span-2"><div class="text-xs text-muted-foreground">Product Description</div><div class="font-medium">{{ $agr['product_description'] ?? '' }}</div></div>
            <div><div class="text-xs text-muted-foreground">Serial Number</div><div class="font-medium">{{ $agr['serial_number'] ?? '' }}</div></div>
            <div>
                <div class="text-xs text-muted-foreground">Created By</div>
                <div class="font-medium">
                    {{ ($agr['creator_name'] ?? '') !== '' && ($agr['creator_name'] ?? null) !== null ? $agr['creator_name'] : ($agr['created_by_code'] ?? '') }}
                    @if (! empty($agr['creator_email']))
                        <span class="text-xs text-muted-foreground">({{ $agr['creator_email'] }})</span>
                    @endif
                </div>
            </div>
            <div><div class="text-xs text-muted-foreground">Effective Date</div><div class="font-medium">{{ $effFormatted }}</div></div>
            <div>
                <div class="text-xs text-muted-foreground">Expiry Date</div>
                <div class="font-medium">{{ $expFormatted }}</div>
                <div class="text-xs text-muted-foreground">{{ $expInfo['label'] ?? $cleanLabel }}</div>
            </div>
            <div><div class="text-xs text-muted-foreground">Tanggal Selesai</div><div class="font-medium">{{ $tanggalSelesaiInput !== '' ? $tanggalSelesaiInput : '-' }}</div></div>
            <div><div class="text-xs text-muted-foreground">Created By Log</div><div class="font-medium">{{ $createdByLog !== '' ? $createdByLog : ($agr['created_by_log'] ?? '-') }}</div></div>
            @if ($note !== '' || ($agr['note'] ?? '') !== '')
                <div class="md:col-span-2">
                    <div class="text-xs text-muted-foreground">Note</div>
                    <div class="font-medium whitespace-pre-wrap">{{ $note !== '' ? $note : ($agr['note'] ?? '') }}</div>
                </div>
            @endif
            @if (! empty($agr['file_attachment']))
                <div class="md:col-span-2">
                    <div class="text-xs text-muted-foreground">Attachment</div>
                    <a href="/assets/uploads/{{ $agr['file_attachment'] }}" target="_blank" class="underline">Download File</a>
                </div>
            @endif
            @if ($parentAgreement)
                <div class="md:col-span-2">
                    <div class="text-xs text-muted-foreground">Parent Agreement</div>
                    <a href="{{ route('documents.show', ['document' => $parentAgreement['uuid'] ?? $parentAgreement['id']]) }}" class="underline">{{ $parentAgreement['document_number'] ?? $parentAgreement['id'] }}</a>
                </div>
            @endif
        </section>
    </section>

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
