@php
    $activeFilterCount = 0;
    if ($dept && $dept !== 'ALL') {
        $activeFilterCount++;
    }
    if ($doc_type && $doc_type !== 'ALL') {
        $activeFilterCount++;
    }
    if ($status && $status !== 'ALL') {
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
    <div class="flex flex-wrap items-center gap-3">
        <div>
            <h2 class="text-sm font-semibold">Documents</h2>
            <p class="text-xs text-muted-foreground">
                {{ $pagination['total'] ?? count($agreements) }} document(s) &middot; Page {{ $pagination['currentPage'] ?? 1 }} of {{ $pagination['totalPages'] ?? 1 }}
            </p>
        </div>
        @if (count($selectedIds))
            <button
                type="button"
                class="btn"
                data-variant="destructive"
                data-size="sm"
                wire:click="bulkDeleteSelected"
                wire:confirm="Delete {{ count($selectedIds) }} selected document(s)?"
            >
                Delete Selected ({{ count($selectedIds) }})
            </button>
        @endif
    </div>

    <div class="flex w-full flex-wrap items-center justify-end gap-2 sm:w-auto">
        <form class="relative w-full sm:w-64 md:w-80" role="search" wire:submit="applyFilters">
            <svg class="pointer-events-none absolute left-2.5 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8" /><path d="m21 21-4.3-4.3" /></svg>
            <input
                id="filter-q"
                type="search"
                name="q"
                wire:model="q"
                class="input w-full pl-8"
                placeholder="Document no, title, customer..."
                aria-label="Search documents"
            >
        </form>

        <details class="relative">
            <summary
                id="filter-trigger"
                class="btn"
                data-variant="outline"
                role="button"
                aria-label="{{ $activeFilterCount ? 'Filter ('.$activeFilterCount.' active)' : 'Filter' }}"
            >
                <svg class="size-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3" /></svg>
                <span>Filter</span>
                @if ($activeFilterCount)
                    <span class="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-muted px-1.5 text-xs font-medium tabular-nums">{{ $activeFilterCount }}</span>
                @endif
            </summary>

            <div class="absolute right-0 z-40 mt-2 w-[min(40rem,calc(100vw-3.5rem))] overflow-hidden rounded-xl border bg-popover p-0 shadow-lg">
                <form id="filter-popover" class="flex flex-col" wire:submit="applyFilters">
                    <div class="border-b px-4 py-3">
                        <h2 class="text-sm font-semibold">Filters</h2>
                        <p class="text-xs text-muted-foreground">Narrow the dashboard by department, status, or date range.</p>
                    </div>

                    <div class="max-h-[min(65vh,32rem)] space-y-4 overflow-y-auto p-4">
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div class="space-y-1">
                                <label for="filter-dept" class="field-label text-xs">Filter Department:</label>
                                <select id="filter-dept" wire:model="dept" class="select w-full">
                                    <option value="ALL" @selected($dept === 'ALL')>All Departments</option>
                                    @foreach ($departments as $department)
                                        <option value="{{ $department['kode_dept'] }}" @selected($dept === $department['kode_dept'])>{{ $department['kode_dept'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="space-y-1">
                                <label for="filter-doc-type" class="field-label text-xs">Document Type</label>
                                <select id="filter-doc-type" wire:model="doc_type" class="select w-full">
                                    <option value="ALL" @selected($doc_type === 'ALL')>All Types</option>
                                    @foreach ($documentTypes as $type)
                                        <option value="{{ $type['code'] }}" @selected($doc_type === $type['code'])>{{ $type['title'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="space-y-1">
                                <label for="filter-status" class="field-label text-xs">Status</label>
                                <select id="filter-status" wire:model="status" class="select w-full">
                                    <option value="ALL" @selected($status === 'ALL')>All Status</option>
                                    <option value="EXPIRED" @selected($status === 'EXPIRED')>Expired</option>
                                    <option value="H90_60" @selected($status === 'H90_60')>H-90 to H-60</option>
                                    <option value="H30_14" @selected($status === 'H30_14')>H-30 to H-14</option>
                                    <option value="H7_3" @selected($status === 'H7_3')>H-7 to H-3</option>
                                    <option value="DEADLINE_ALL" @selected($status === 'DEADLINE_ALL')>Deadline (H-90 to H-0)</option>
                                    <option value="ACTIVE" @selected($status === 'ACTIVE')>Active / No Expiry</option>
                                </select>
                            </div>
                            <div class="space-y-1">
                                <label for="filter-company" class="field-label text-xs">Company</label>
                                <select id="filter-company" wire:model="company" class="select w-full">
                                    <option value="ALL" @selected($company === 'ALL')>All Companies</option>
                                    @foreach (($filters['companyOptions'] ?? []) as $option)
                                        <option value="{{ $option }}" @selected($company === $option)>{{ $option }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="space-y-1">
                                <label for="filter-date-field" class="field-label text-xs">Date Field</label>
                                <select id="filter-date-field" wire:model="date_field" class="select w-full">
                                    <option value="" @selected($date_field === '')>Any</option>
                                    <option value="effective_date" @selected($date_field === 'effective_date')>Effective Date</option>
                                    <option value="expiry_date" @selected($date_field === 'expiry_date')>Expiry Date</option>
                                    <option value="tanggal_selesai" @selected($date_field === 'tanggal_selesai')>Tanggal Selesai</option>
                                </select>
                            </div>
                            <div class="space-y-1">
                                <label for="filter-date-from" class="field-label text-xs">Date From</label>
                                <input id="filter-date-from" type="text" wire:model="date_from" class="input w-full" placeholder="dd/mm/yyyy">
                            </div>
                            <div class="space-y-1">
                                <label for="filter-date-to" class="field-label text-xs">Date To</label>
                                <input id="filter-date-to" type="text" wire:model="date_to" class="input w-full" placeholder="dd/mm/yyyy">
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 border-t px-4 py-3">
                        <div class="flex items-center gap-2 text-sm">
                            <input
                                id="filter-pending-docno"
                                name="pending_docno"
                                type="checkbox"
                                wire:click="togglePendingDocNo"
                                @checked($pending_docno === '1')
                            >
                            <label for="filter-pending-docno" class="font-normal">Pending Doc No Only</label>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" class="btn" data-variant="outline" wire:click="resetFilters">Reset</button>
                            <button type="submit" class="btn">Apply Filters</button>
                        </div>
                    </div>
                </form>
            </div>
        </details>
    </div>
</div>
