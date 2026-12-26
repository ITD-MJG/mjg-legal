<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <h1 class="text-2xl font-semibold">Ekspor dokumen</h1>
            <p class="text-sm text-muted-foreground">Pratinjau dan unduh data dokumen legal yang difilter.</p>
        </div>
        <div class="flex gap-2 print:hidden">
            <button type="button" class="btn" data-variant="outline" onclick="window.print()">Cetak</button>
            <a href="{{ $downloadUrl }}" class="btn">Unduh XLSX</a>
        </div>
    </div>

    <div class="flex gap-2 print:hidden">
        <button type="button" class="btn" data-variant="{{ $datasetMode === 'agreements' ? 'default' : 'outline' }}" wire:click="switchDataset('agreements')" aria-pressed="{{ $datasetMode === 'agreements' ? 'true' : 'false' }}">Perjanjian</button>
        <button type="button" class="btn" data-variant="{{ $datasetMode === 'deadlines' ? 'default' : 'outline' }}" wire:click="switchDataset('deadlines')" aria-pressed="{{ $datasetMode === 'deadlines' ? 'true' : 'false' }}">Pemantauan tenggat</button>
    </div>

    <form class="print:hidden" wire:submit="applyFilters">
        <section class="card py-0">
            <div class="grid gap-3 p-4 md:grid-cols-4 lg:grid-cols-6">
                <div class="space-y-1">
                    <label for="export-dept" class="field-label text-xs">Departemen</label>
                    <select id="export-dept" wire:model="dept" class="select w-full">
                        <option value="ALL" @selected($dept === 'ALL')>Semua departemen</option>
                        @foreach ($departments as $department)
                            <option value="{{ $department['kode_dept'] }}" @selected($dept === $department['kode_dept'])>{{ $department['kode_dept'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="space-y-1">
                    <label for="export-company" class="field-label text-xs">Perusahaan</label>
                    <select id="export-company" wire:model="company" class="select w-full">
                        <option value="ALL" @selected($company === 'ALL')>Semua perusahaan</option>
                        @foreach ($companyOptions as $option)
                            <option value="{{ $option }}" @selected($company === $option)>{{ $option }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="space-y-1">
                    <label for="export-doc-type" class="field-label text-xs">Jenis dokumen</label>
                    <select id="export-doc-type" wire:model="doc_type" class="select w-full">
                        <option value="ALL" @selected($doc_type === 'ALL')>Semua jenis</option>
                        @foreach ($documentTypes as $type)
                            <option value="{{ $type['code'] }}" @selected($doc_type === $type['code'])>{{ $type['title'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="space-y-1">
                    <label for="export-proses" class="field-label text-xs">Proses</label>
                    <select id="export-proses" wire:model="proses" class="select w-full">
                        <option value="ALL" @selected($proses === 'ALL')>Semua proses</option>
                        <option value="PENGAJUAN" @selected($proses === 'PENGAJUAN')>Pengajuan</option>
                        <option value="BERJALAN" @selected($proses === 'BERJALAN')>Berjalan</option>
                        <option value="SELESAI" @selected($proses === 'SELESAI')>Selesai</option>
                        <option value="CANCELED" @selected($proses === 'CANCELED')>Dibatalkan</option>
                    </select>
                </div>
                <div class="space-y-1">
                    <label for="export-status" class="field-label text-xs">Status kedaluwarsa</label>
                    <select id="export-status" wire:model="status" class="select w-full">
                        <option value="all" @selected($status === 'all')>Semua status</option>
                        <option value="expired" @selected($status === 'expired')>Kedaluwarsa</option>
                        <option value="h90_60" @selected($status === 'h90_60')>H-90 s.d. H-60</option>
                        <option value="h30_14" @selected($status === 'h30_14')>H-30 s.d. H-14</option>
                        <option value="h7_3" @selected($status === 'h7_3')>H-7 s.d. H-3</option>
                        <option value="deadline_all" @selected($status === 'deadline_all')>Tenggat (H-90 s.d. H-0)</option>
                        <option value="active" @selected($status === 'active')>Aktif / tanpa kedaluwarsa</option>
                    </select>
                </div>
                <div class="space-y-1">
                    <label for="export-date-field" class="field-label text-xs">Kolom tanggal</label>
                    <select id="export-date-field" wire:model="date_field" class="select w-full">
                        <option value="" @selected($date_field === '')>Semua</option>
                        <option value="effective_date" @selected($date_field === 'effective_date')>Tanggal berlaku</option>
                        <option value="expiry_date" @selected($date_field === 'expiry_date')>Tanggal kedaluwarsa</option>
                        <option value="created_at" @selected($date_field === 'created_at')>Tanggal input</option>
                        <option value="tanggal_selesai" @selected($date_field === 'tanggal_selesai')>Tanggal selesai</option>
                    </select>
                </div>
                <div class="space-y-1">
                    <label for="export-date-from" class="field-label text-xs">Dari tanggal</label>
                    <input id="export-date-from" type="text" wire:model="date_from" class="input w-full" placeholder="hh/bb/tttt">
                </div>
                <div class="space-y-1">
                    <label for="export-date-to" class="field-label text-xs">Sampai tanggal</label>
                    <input id="export-date-to" type="text" wire:model="date_to" class="input w-full" placeholder="hh/bb/tttt">
                </div>
                <div class="space-y-1 md:col-span-2">
                    <label for="export-search" class="field-label text-xs">Cari</label>
                    <input id="export-search" type="search" wire:model="q" class="input w-full">
                </div>
                <div class="flex items-end gap-2 md:col-span-2">
                    <button type="submit" class="btn" wire:loading.attr="disabled" wire:target="applyFilters">Terapkan filter</button>
                    <button type="button" class="btn" data-variant="outline" wire:click="resetFilters">Atur ulang</button>
                </div>
            </div>
        </section>
    </form>

    <section class="card gap-0 overflow-hidden py-0">
        <div class="space-y-1 border-b px-4 py-3 text-center">
            @if (! empty($dataset['form_meta']['show_form_meta']))
                <div class="flex flex-wrap justify-between gap-2 text-xs text-muted-foreground">
                    <span>No. dokumen: {{ $dataset['form_meta']['doc_no'] }}</span>
                    <span>Berlaku: {{ $dataset['form_meta']['effective_date'] }}</span>
                    <span>Revisi: {{ $dataset['form_meta']['revision_no'] }}</span>
                    <span>Halaman: {{ $dataset['form_meta']['page_no'] }}</span>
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
                                <td colspan="{{ count($dataset['columns'] ?? []) ?: 1 }}" class="border p-6 text-center text-muted-foreground">Data tidak ditemukan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</div>
