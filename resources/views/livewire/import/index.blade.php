<div class="space-y-4">
    <div>
        <h1 class="text-2xl font-semibold">Impor Excel</h1>
        <p class="text-sm text-muted-foreground">Unggah berkas Excel untuk pratinjau dan impor dokumen legal.</p>
    </div>

    <section class="card">
        <header>
            <h2>Unduh templat</h2>
        </header>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('import.index', ['download_template' => 'ALL']) }}" class="btn" data-variant="outline" data-size="sm">Semua templat</a>
            <a href="{{ route('import.index', ['download_template' => 'COOPERATION']) }}" class="btn" data-variant="outline" data-size="sm">Kerja sama</a>
            <a href="{{ route('import.index', ['download_template' => 'COMPANY']) }}" class="btn" data-variant="outline" data-size="sm">Dokumen perusahaan</a>
            <a href="{{ route('import.index', ['download_template' => 'PRINCIPAL']) }}" class="btn" data-variant="outline" data-size="sm">Dokumen prinsipal</a>
            <a href="{{ route('import.index', ['download_template' => 'DRAFTING_REVIEW']) }}" class="btn" data-variant="outline" data-size="sm">Log drafting / review</a>
        </div>
    </section>

    <form wire:submit="preview">
        <section class="card">
            <header>
                <h2>Unggah berkas Excel</h2>
            </header>
            <div class="grid gap-4 md:grid-cols-2">
                <div class="space-y-1 md:col-span-2" role="group">
                    <label for="excel_file">Berkas Excel / CSV (.xlsx / .csv) <span class="text-destructive">*</span></label>
                    <input id="excel_file" type="file" wire:model="excel_file" class="input w-full" accept=".xlsx,.csv" required>
                    @error('excel_file')
                        <p role="alert" class="text-xs text-destructive">{{ $message }}</p>
                    @enderror
                </div>
                <div class="space-y-1" role="group">
                    <label for="doc_type_mode">Mode jenis dokumen</label>
                    <select id="doc_type_mode" wire:model="doc_type_mode" class="select w-full">
                        <option value="AUTO" @selected($doc_type_mode === 'AUTO')>Deteksi otomatis dari Excel (disarankan)</option>
                        @foreach ($documentTypes as $type)
                            <option value="{{ $type['code'] }}" @selected($doc_type_mode === $type['code'])>{{ $type['code'] }} — {{ $type['title'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="space-y-1" role="group">
                    <label for="default_dept">Departemen bawaan</label>
                    <select id="default_dept" wire:model="default_dept" class="select w-full">
                        @foreach ($importDepts as $department)
                            <option value="{{ $department['kode_dept'] }}" @selected($default_dept === $department['kode_dept'])>{{ $department['kode_dept'] }} - {{ $department['nama_dept'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="space-y-1" role="group">
                    <label for="status_mode">Mode status</label>
                    <select id="status_mode" wire:model="status_mode" class="select w-full">
                        <option value="AUTO" @selected($status_mode === 'AUTO')>Deteksi otomatis dari Excel &amp; isi</option>
                        <option value="PENGAJUAN" @selected($status_mode === 'PENGAJUAN')>Paksa: Pengajuan</option>
                        <option value="BERJALAN" @selected($status_mode === 'BERJALAN')>Paksa: Berjalan</option>
                        <option value="SELESAI" @selected($status_mode === 'SELESAI')>Paksa: Selesai</option>
                        <option value="CANCELED" @selected($status_mode === 'CANCELED')>Paksa: Dibatalkan</option>
                    </select>
                </div>
                <div class="flex items-end">
                    <button type="submit" class="btn" wire:loading.attr="disabled" wire:target="preview">Pratinjau impor</button>
                </div>
            </div>
        </section>
    </form>

    @if (! empty($preview['rows']))
        <section class="card gap-0 overflow-hidden py-0">
            <header class="flex flex-wrap items-center justify-between gap-2 border-b px-4 py-3">
                <div>
                    <h2>Pratinjau impor</h2>
                    <p class="text-xs text-muted-foreground">
                        Berkas: {{ $preview['filename'] ?? 'Berkas Excel' }} &middot; {{ count($preview['rows']) }} baris
                        @if (! empty($preview['skipped']))
                            &middot; {{ count($preview['skipped']) }} dilewati
                        @endif
                    </p>
                </div>
                <button type="button" class="btn" data-variant="outline" data-size="sm" wire:click="clearPreview" wire:loading.attr="disabled" wire:target="clearPreview">Hapus pratinjau</button>
            </header>
            <div class="space-y-3 p-4">
                <div class="flex flex-wrap items-center gap-3">
                    <label for="duplicate_mode" class="field-label text-sm">Duplikat:</label>
                    <select id="duplicate_mode" wire:model="duplicateMode" class="select">
                        <option value="skip" @selected($duplicateMode === 'skip')>Lewati duplikat yang ada</option>
                        <option value="update" @selected($duplicateMode === 'update')>Perbarui duplikat yang ada</option>
                        <option value="insert" @selected($duplicateMode === 'insert')>Tambah sebagai data baru</option>
                    </select>
                    <span class="text-xs text-muted-foreground">Dipilih: {{ $selectedCount }} / {{ count($preview['rows']) }}</span>
                </div>
                <div class="overflow-x-auto">
                    <div class="table-container">
                        <table class="table w-full text-xs">
                            <thead>
                                <tr class="border-b text-left">
                                    <th class="p-2">
                                        <input type="checkbox" class="checkbox" wire:key="select-all-{{ (int) $allSelected }}" x-on:change="$wire.toggleAll()" @checked($allSelected) aria-label="Pilih semua baris">
                                    </th>
                                    <th class="p-2">Baris</th>
                                    <th class="p-2">Jenis</th>
                                    <th class="p-2">Dept</th>
                                    <th class="p-2">Perusahaan</th>
                                    <th class="p-2">Dokumen</th>
                                    <th class="p-2">Kedaluwarsa</th>
                                    <th class="p-2">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($preview['rows'] as $idx => $row)
                                    <tr wire:key="import-row-{{ $idx }}" class="border-b align-top {{ $row['row_class'] ?? '' }}">
                                        <td class="p-2 align-top">
                                            <input type="checkbox" class="checkbox" wire:model.live="selected.{{ $idx }}" aria-label="Pilih baris {{ $idx + 1 }}">
                                        </td>
                                        <td class="whitespace-normal p-2 align-top">
                                            #{{ $row['source_row'] ?? ($idx + 1) }}
                                            <div class="text-muted-foreground">{{ $row['source_sheet'] ?? '' }}</div>
                                        </td>
                                        <td class="whitespace-normal p-2 align-top">
                                            <select wire:model="rowDocType.{{ $idx }}" class="select w-full" aria-label="Jenis dokumen baris {{ $idx + 1 }}">
                                                @foreach ($documentTypes as $type)
                                                    <option value="{{ $type['code'] }}" @selected(($rowDocType[$idx] ?? $row['doc_type'] ?? '') === $type['code'])>{{ $type['code'] }}</option>
                                                @endforeach
                                                @php $currentRowType = $rowDocType[$idx] ?? $row['doc_type'] ?? ''; @endphp
                                                @if ($currentRowType !== '' && ! collect($documentTypes)->contains('code', $currentRowType))
                                                    <option value="{{ $currentRowType }}" selected>{{ $currentRowType }}</option>
                                                @endif
                                            </select>
                                        </td>
                                        <td class="whitespace-normal p-2 align-top">
                                            <select wire:model="rowDept.{{ $idx }}" class="select w-full" aria-label="Departemen baris {{ $idx + 1 }}">
                                                @foreach ($importDepts as $department)
                                                    <option value="{{ $department['kode_dept'] }}" @selected(($rowDept[$idx] ?? $row['department'] ?? '') === $department['kode_dept'])>{{ $department['kode_dept'] }}</option>
                                                @endforeach
                                                @php $currentRowDept = $rowDept[$idx] ?? $row['department'] ?? ''; @endphp
                                                @if ($currentRowDept !== '' && ! collect($importDepts)->contains('kode_dept', $currentRowDept))
                                                    <option value="{{ $currentRowDept }}" selected>{{ $currentRowDept }}</option>
                                                @endif
                                            </select>
                                        </td>
                                        <td class="whitespace-normal p-2 align-top">
                                            <select wire:model="rowCompany.{{ $idx }}" class="select w-full" aria-label="Perusahaan baris {{ $idx + 1 }}">
                                                <option value="" @selected(($rowCompany[$idx] ?? '') === '')>--</option>
                                                @foreach ($companyOptions as $company)
                                                    <option value="{{ $company }}" @selected(($rowCompany[$idx] ?? $row['company_name'] ?? '') === $company)>{{ $company }}</option>
                                                @endforeach
                                                @php $currentRowCompany = $rowCompany[$idx] ?? $row['company_name'] ?? ''; @endphp
                                                @if ($currentRowCompany !== '' && ! in_array($currentRowCompany, $companyOptions, true))
                                                    <option value="{{ $currentRowCompany }}" selected>{{ $currentRowCompany }}</option>
                                                @endif
                                            </select>
                                        </td>
                                        <td class="whitespace-normal p-2 align-top">
                                            <div class="font-semibold">{{ $row['document_number'] ?? '' }}</div>
                                            <div>{{ $row['document_title'] ?? '' }}</div>
                                            <div class="text-muted-foreground">{{ $row['customer'] ?? '' }}</div>
                                            @if (! empty($row['duplicate_id']))
                                                <span class="badge mt-1" data-variant="destructive">Sudah ada di basis data (#{{ $row['duplicate_id'] }})</span>
                                            @endif
                                        </td>
                                        <td class="whitespace-normal p-2 align-top">
                                            <div>{{ $row['expiry_date'] ?? '' }}</div>
                                            <span>{{ $row['expiry_short_label'] ?? ($row['expiry_info']['short_label'] ?? '') }}</span>
                                            @if (! empty($row['date_warnings']))
                                                <div class="text-destructive">{{ implode('; ', (array) $row['date_warnings']) }}</div>
                                            @endif
                                        </td>
                                        <td class="whitespace-normal p-2 align-top">
                                            <select wire:model="rowStatus.{{ $idx }}" class="select w-full" aria-label="Status baris {{ $idx + 1 }}">
                                                <option value="PENGAJUAN" @selected(($rowStatus[$idx] ?? $row['status_proses'] ?? 'PENGAJUAN') === 'PENGAJUAN')>Pengajuan</option>
                                                <option value="BERJALAN" @selected(($rowStatus[$idx] ?? $row['status_proses'] ?? 'PENGAJUAN') === 'BERJALAN')>Berjalan</option>
                                                <option value="SELESAI" @selected(($rowStatus[$idx] ?? $row['status_proses'] ?? 'PENGAJUAN') === 'SELESAI')>Selesai</option>
                                                <option value="CANCELED" @selected(($rowStatus[$idx] ?? $row['status_proses'] ?? 'PENGAJUAN') === 'CANCELED')>Dibatalkan</option>
                                            </select>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="flex justify-end">
                    <button type="button" class="btn" wire:click="confirm" wire:loading.attr="disabled" wire:target="confirm">Konfirmasi &amp; impor</button>
                </div>
            </div>
        </section>
    @endif
</div>
