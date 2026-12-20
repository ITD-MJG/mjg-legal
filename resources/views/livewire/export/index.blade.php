<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <h1 class="text-2xl font-semibold">Export Documents</h1>
            <p class="text-sm text-muted-foreground">Preview and download filtered legal document data.</p>
        </div>
        <div class="flex gap-2 print:hidden">
            <button type="button" class="btn" data-variant="outline" onclick="window.print()">Print</button>
            <a href="{{ $downloadUrl }}" class="btn">Download XLSX</a>
        </div>
    </div>

    <div class="flex gap-2 print:hidden">
        <button type="button" class="btn" data-variant="{{ $datasetMode === 'agreements' ? 'default' : 'outline' }}" wire:click="switchDataset('agreements')" aria-pressed="{{ $datasetMode === 'agreements' ? 'true' : 'false' }}">Agreements</button>
        <button type="button" class="btn" data-variant="{{ $datasetMode === 'deadlines' ? 'default' : 'outline' }}" wire:click="switchDataset('deadlines')" aria-pressed="{{ $datasetMode === 'deadlines' ? 'true' : 'false' }}">Deadline Monitoring</button>
    </div>

    <form class="print:hidden" wire:submit="applyFilters">
        <section class="card py-0">
            <div class="grid gap-3 p-4 md:grid-cols-4 lg:grid-cols-6">
                <div class="space-y-1">
                    <label for="export-dept" class="field-label text-xs">Department</label>
                    <select id="export-dept" wire:model="dept" class="select w-full">
                        <option value="ALL" @selected($dept === 'ALL')>All Departments</option>
                        @foreach ($departments as $department)
                            <option value="{{ $department['kode_dept'] }}" @selected($dept === $department['kode_dept'])>{{ $department['kode_dept'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="space-y-1">
                    <label for="export-company" class="field-label text-xs">Company</label>
                    <select id="export-company" wire:model="company" class="select w-full">
                        <option value="ALL" @selected($company === 'ALL')>All Companies</option>
                        @foreach ($companyOptions as $option)
                            <option value="{{ $option }}" @selected($company === $option)>{{ $option }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="space-y-1">
                    <label for="export-doc-type" class="field-label text-xs">Document Type</label>
                    <select id="export-doc-type" wire:model="doc_type" class="select w-full">
                        <option value="ALL" @selected($doc_type === 'ALL')>All Types</option>
                        @foreach ($documentTypes as $type)
                            <option value="{{ $type['code'] }}" @selected($doc_type === $type['code'])>{{ $type['title'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="space-y-1">
                    <label for="export-proses" class="field-label text-xs">Process</label>
                    <select id="export-proses" wire:model="proses" class="select w-full">
                        <option value="ALL" @selected($proses === 'ALL')>All Process</option>
                        <option value="PENGAJUAN" @selected($proses === 'PENGAJUAN')>PENGAJUAN</option>
                        <option value="BERJALAN" @selected($proses === 'BERJALAN')>BERJALAN</option>
                        <option value="SELESAI" @selected($proses === 'SELESAI')>SELESAI</option>
                        <option value="CANCELED" @selected($proses === 'CANCELED')>CANCELED</option>
                    </select>
                </div>
                <div class="space-y-1">
                    <label for="export-status" class="field-label text-xs">Expiry Status</label>
                    <select id="export-status" wire:model="status" class="select w-full">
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
                    <label for="export-date-field" class="field-label text-xs">Date Field</label>
                    <select id="export-date-field" wire:model="date_field" class="select w-full">
                        <option value="" @selected($date_field === '')>Any</option>
                        <option value="effective_date" @selected($date_field === 'effective_date')>Effective Date</option>
                        <option value="expiry_date" @selected($date_field === 'expiry_date')>Expiry Date</option>
                        <option value="created_at" @selected($date_field === 'created_at')>Input Date</option>
                        <option value="tanggal_selesai" @selected($date_field === 'tanggal_selesai')>Tanggal Selesai</option>
                    </select>
                </div>
                <div class="space-y-1">
                    <label for="export-date-from" class="field-label text-xs">Date From</label>
                    <input id="export-date-from" type="text" wire:model="date_from" class="input w-full" placeholder="dd/mm/yyyy">
                </div>
                <div class="space-y-1">
                    <label for="export-date-to" class="field-label text-xs">Date To</label>
                    <input id="export-date-to" type="text" wire:model="date_to" class="input w-full" placeholder="dd/mm/yyyy">
                </div>
                <div class="space-y-1 md:col-span-2">
                    <label for="export-search" class="field-label text-xs">Search</label>
                    <input id="export-search" type="search" wire:model="q" class="input w-full">
                </div>
                <div class="flex items-end gap-2 md:col-span-2">
                    <button type="submit" class="btn" wire:loading.attr="disabled" wire:target="applyFilters">Apply Filters</button>
                    <button type="button" class="btn" data-variant="outline" wire:click="resetFilters">Reset</button>
                </div>
            </div>
        </section>
    </form>

    <section class="card gap-0 overflow-hidden py-0">
        <div class="space-y-1 border-b px-4 py-3 text-center">
            @if (! empty($dataset['form_meta']['show_form_meta']))
                <div class="flex flex-wrap justify-between gap-2 text-xs text-muted-foreground">
                    <span>Doc No: {{ $dataset['form_meta']['doc_no'] }}</span>
                    <span>Effective: {{ $dataset['form_meta']['effective_date'] }}</span>
                    <span>Revision: {{ $dataset['form_meta']['revision_no'] }}</span>
                    <span>Page: {{ $dataset['form_meta']['page_no'] }}</span>
                </div>
            @endif
            <h2 class="font-semibold">{{ $dataset['title'] }}</h2>
            @if (! empty($dataset['subtitle']))
                <p class="text-sm text-muted-foreground">{{ $dataset['subtitle'] }}</p>
            @endif
        </div>
        <div class="overflow-x-auto rounded-b-xl px-0">
            <div class="table-container">
                <table class="table w-full border-collapse text-xs">
                    <thead>
                        @if (! empty($dataset['header_groups']))
                            <tr>
                                @foreach ($dataset['header_groups'] as $group)
                                    <th colspan="{{ $group['colspan'] }}" class="border p-2 text-center font-semibold">{{ $group['label'] }}</th>
                                @endforeach
                            </tr>
                        @endif
                        <tr>
                            @foreach (($dataset['columns'] ?? []) as $column)
                                <th class="border p-2 text-left font-semibold" @if (! empty($column['width'])) style="width: {{ $column['width'] }}" @endif>{{ $column['label'] }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse (($dataset['rows'] ?? []) as $row)
                            <tr class="border-b last:border-0 {{ $row['row_state'] ?? '' }}">
                                @foreach (($row['cells'] ?? []) as $cell)
                                    <td class="border p-2 align-top @if (! empty($cell['center'])) text-center @endif @if (! empty($cell['bold'])) font-semibold @endif @if (str_contains((string) ($cell['text'] ?? ''), "\n")) whitespace-pre-wrap @endif">{{ $cell['text'] ?? '' }}</td>
                                @endforeach
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ count($dataset['columns'] ?? []) ?: 1 }}" class="border p-6 text-center text-muted-foreground">No data found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</div>
