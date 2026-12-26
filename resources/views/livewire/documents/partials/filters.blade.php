@php
    $activeFilterCount = 0;
    if ($dept && $dept !== 'ALL') {
        $activeFilterCount++;
    }
    if ($doc_type && $doc_type !== 'ALL') {
        $activeFilterCount++;
    }
    if ($status && $status !== 'all') {
        $activeFilterCount++;
    }
    if ($company && $company !== 'ALL') {
        $activeFilterCount++;
    }
    if ($date_field && $date_field !== 'expiry_date') {
        $activeFilterCount++;
    }
    if ($date_from || $date_to) {
        $activeFilterCount++;
    }
    if ($pending_docno) {
        $activeFilterCount++;
    }
@endphp

<div class="flex flex-wrap items-center justify-between gap-3 border-b px-4 py-3 md:px-5">
    <form class="relative w-full sm:w-64 md:w-80" role="search" wire:submit="applyFilters">
        <svg class="pointer-events-none absolute left-2.5 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8" /><path d="m21 21-4.3-4.3" /></svg>
        <input
            id="filter-q"
            type="search"
            name="q"
            wire:model="q"
            class="input w-full pl-8"
            placeholder="No. dokumen, judul, pelanggan..."
            aria-label="Cari dokumen"
        >
    </form>

    <div class="ml-auto flex flex-wrap items-center gap-2">
        @if (count($selectedIds))
            <button
                type="button"
                class="btn"
                data-variant="destructive"
                data-size="sm"
                x-on:click="$dispatch('confirm-delete', { message: 'Hapus {{ count($selectedIds) }} dokumen terpilih? Tindakan ini tidak dapat dibatalkan.', action: () => $wire.bulkDeleteSelected() })"
            >
                Hapus terpilih ({{ count($selectedIds) }})
            </button>
        @endif

        <x-filter-popover name="documents" :count="$activeFilterCount" class="max-h-[70vh] w-[40rem] overflow-y-auto!">
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div class="space-y-1">
                                <label for="filter-dept" class="field-label text-xs">Departemen</label>
                                <select id="filter-dept" wire:model="dept" class="select w-full">
                                    <option value="ALL" @selected($dept === 'ALL')>Semua departemen</option>
                                    @foreach ($departments as $department)
                                        <option value="{{ $department['kode_dept'] }}" @selected($dept === $department['kode_dept'])>{{ $department['kode_dept'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="space-y-1">
                                <label for="filter-doc-type" class="field-label text-xs">Jenis dokumen</label>
                                <select id="filter-doc-type" wire:model="doc_type" class="select w-full">
                                    <option value="ALL" @selected($doc_type === 'ALL')>Semua jenis</option>
                                    @foreach ($documentTypes as $type)
                                        <option value="{{ $type['code'] }}" @selected($doc_type === $type['code'])>{{ $type['title'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="space-y-1">
                                <label for="filter-status" class="field-label text-xs">Status</label>
                                <select id="filter-status" wire:model="status" class="select w-full">
                                    <option value="all" @selected($status === 'all')>Semua status</option>
                                    <option value="safe" @selected($status === 'safe')>Aman (> H-90)</option>
                                    <option value="deadline" @selected($status === 'deadline')>Tenggat (H-90 s.d. H-31)</option>
                                    <option value="urgent" @selected($status === 'urgent')>Mendesak (H-30 s.d. H-0)</option>
                                    <option value="expired" @selected($status === 'expired')>Kedaluwarsa</option>
                                </select>
                            </div>
                            <div class="space-y-1">
                                <label for="filter-company" class="field-label text-xs">Perusahaan</label>
                                <select id="filter-company" wire:model="company" class="select w-full">
                                    <option value="ALL" @selected($company === 'ALL')>Semua perusahaan</option>
                                    @foreach (($filters['companyOptions'] ?? []) as $option)
                                        <option value="{{ $option }}" @selected($company === $option)>{{ $option }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="space-y-1">
                                <label for="filter-date-field" class="field-label text-xs">Kolom tanggal</label>
                                <select id="filter-date-field" wire:model="date_field" class="select w-full">
                                    <option value="" @selected($date_field === '')>Semua</option>
                                    <option value="effective_date" @selected($date_field === 'effective_date')>Tanggal berlaku</option>
                                    <option value="expiry_date" @selected($date_field === 'expiry_date')>Tanggal kedaluwarsa</option>
                                    <option value="tanggal_selesai" @selected($date_field === 'tanggal_selesai')>Tanggal selesai</option>
                                </select>
                            </div>
                            <div class="space-y-1">
                                <label for="filter-date-from" class="field-label text-xs">Dari tanggal</label>
                                <input id="filter-date-from" type="text" wire:model="date_from" class="input w-full" placeholder="dd/mm/yyyy">
                            </div>
                            <div class="space-y-1">
                                <label for="filter-date-to" class="field-label text-xs">Sampai tanggal</label>
                                <input id="filter-date-to" type="text" wire:model="date_to" class="input w-full" placeholder="dd/mm/yyyy">
                            </div>
                        </div>
                        <div class="flex items-center gap-2 text-sm">
                            <input
                                id="filter-pending-docno"
                                name="pending_docno"
                                type="checkbox"
                                wire:click="togglePendingDocNo"
                                @checked($pending_docno === '1')
                            >
                            <label for="filter-pending-docno" class="font-normal">Nomor dokumen belum diisi</label>
                        </div>
        </x-filter-popover>

        {{-- Each option is hidden below the breakpoint at which its column appears. --}}
        <div class="popover hidden sm:block">
            <button id="documents-columns-trigger" type="button" class="btn w-fit" data-variant="outline"
                aria-expanded="false" aria-controls="documents-columns-popover" wire:ignore.self>
                <x-heroicon name="view-columns" class="size-4" />
                <span>Kolom</span>
            </button>
            <div id="documents-columns-popover" class="w-48" data-popover data-align="end" aria-hidden="true" inert wire:ignore.self>
                <div class="flex flex-col gap-2" role="group" aria-label="Kolom yang ditampilkan">
                    @foreach (['detail' => ['Pihak Terkait', 'flex'], 'department' => ['Dept', 'hidden md:flex'], 'status' => ['Status', 'hidden md:flex'], 'created' => ['Dibuat', 'hidden xl:flex'], 'effective' => ['Berlaku', 'hidden xl:flex']] as $column => [$label, $display])
                        <label class="{{ $display }} items-center gap-2 text-sm">
                            <input type="checkbox" x-model="cols.{{ $column }}">
                            <span>{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>
