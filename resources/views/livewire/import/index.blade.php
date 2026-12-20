<div class="space-y-4">
    <div>
        <h1 class="text-2xl font-semibold">Import Excel</h1>
        <p class="text-sm text-muted-foreground">Upload an Excel file to preview and import legal documents.</p>
    </div>

    <section class="card">
        <header>
            <h2>Download Template</h2>
        </header>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('import.index', ['download_template' => 'ALL']) }}" class="btn" data-variant="outline" data-size="sm">All Templates</a>
            <a href="{{ route('import.index', ['download_template' => 'COOPERATION']) }}" class="btn" data-variant="outline" data-size="sm">Cooperation</a>
            <a href="{{ route('import.index', ['download_template' => 'COMPANY']) }}" class="btn" data-variant="outline" data-size="sm">Company Document</a>
            <a href="{{ route('import.index', ['download_template' => 'PRINCIPAL']) }}" class="btn" data-variant="outline" data-size="sm">Principal Document</a>
            <a href="{{ route('import.index', ['download_template' => 'DRAFTING_REVIEW']) }}" class="btn" data-variant="outline" data-size="sm">Drafting / Review Log</a>
        </div>
    </section>

    <form wire:submit="preview">
        <section class="card">
            <header>
                <h2>Upload Excel File</h2>
            </header>
            <div class="grid gap-4 md:grid-cols-2">
                <div class="space-y-1 md:col-span-2" role="group">
                    <label for="excel_file">Excel / CSV File (.xlsx / .csv) <span class="text-destructive">*</span></label>
                    <input id="excel_file" type="file" wire:model="excel_file" class="input w-full" accept=".xlsx,.csv" required>
                    @error('excel_file')
                        <p role="alert" class="text-xs text-destructive">{{ $message }}</p>
                    @enderror
                </div>
                <div class="space-y-1" role="group">
                    <label for="doc_type_mode">Document Type Mode</label>
                    <select id="doc_type_mode" wire:model="doc_type_mode" class="select w-full">
                        <option value="AUTO" @selected($doc_type_mode === 'AUTO')>Auto-Detect from Excel (Recommended)</option>
                        @foreach ($documentTypes as $type)
                            <option value="{{ $type['code'] }}" @selected($doc_type_mode === $type['code'])>{{ $type['code'] }} — {{ $type['title'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="space-y-1" role="group">
                    <label for="default_dept">Default Department</label>
                    <select id="default_dept" wire:model="default_dept" class="select w-full">
                        @foreach ($importDepts as $department)
                            <option value="{{ $department['kode_dept'] }}" @selected($default_dept === $department['kode_dept'])>{{ $department['kode_dept'] }} - {{ $department['nama_dept'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="space-y-1" role="group">
                    <label for="status_mode">Status Mode</label>
                    <select id="status_mode" wire:model="status_mode" class="select w-full">
                        <option value="AUTO" @selected($status_mode === 'AUTO')>Auto-Detect from Excel &amp; Content</option>
                        <option value="PENGAJUAN" @selected($status_mode === 'PENGAJUAN')>Force: Submission</option>
                        <option value="BERJALAN" @selected($status_mode === 'BERJALAN')>Force: On Process (In Progress)</option>
                        <option value="SELESAI" @selected($status_mode === 'SELESAI')>Force: Completed</option>
                        <option value="CANCELED" @selected($status_mode === 'CANCELED')>Force: Canceled</option>
                    </select>
                </div>
                <div class="flex items-end">
                    <button type="submit" class="btn" wire:loading.attr="disabled" wire:target="preview">Preview Import</button>
                </div>
            </div>
        </section>
    </form>

    @if (! empty($preview['rows']))
        <section class="card gap-0 overflow-hidden py-0">
            <header class="flex flex-wrap items-center justify-between gap-2 border-b px-4 py-3">
                <div>
                    <h2>Import Preview</h2>
                    <p class="text-xs text-muted-foreground">
                        File: {{ $preview['filename'] ?? 'Excel File' }} &middot; {{ count($preview['rows']) }} row(s)
                        @if (! empty($preview['skipped']))
                            &middot; {{ count($preview['skipped']) }} skipped
                        @endif
                    </p>
                </div>
                <button type="button" class="btn" data-variant="outline" data-size="sm" wire:click="clearPreview" wire:loading.attr="disabled" wire:target="clearPreview">Clear Preview</button>
            </header>
            <div class="space-y-3 p-4">
                <div class="flex flex-wrap items-center gap-3">
                    <label for="duplicate_mode" class="field-label text-sm">Duplicates:</label>
                    <select id="duplicate_mode" wire:model="duplicateMode" class="select">
                        <option value="skip" @selected($duplicateMode === 'skip')>Skip Existing Duplicates</option>
                        <option value="update" @selected($duplicateMode === 'update')>Update Existing Duplicates</option>
                        <option value="insert" @selected($duplicateMode === 'insert')>Insert as New</option>
                    </select>
                    <span class="text-xs text-muted-foreground">Selected: {{ $selectedCount }} / {{ count($preview['rows']) }}</span>
                </div>
                <div class="overflow-x-auto">
                    <div class="table-container">
                        <table class="table w-full text-xs">
                            <thead>
                                <tr class="border-b text-left">
                                    <th class="p-2">
                                        <input type="checkbox" class="checkbox" wire:click="toggleAll" @checked($allSelected) aria-label="Select all rows">
                                    </th>
                                    <th class="p-2">Row</th>
                                    <th class="p-2">Type</th>
                                    <th class="p-2">Department</th>
                                    <th class="p-2">Company</th>
                                    <th class="p-2">Document</th>
                                    <th class="p-2">Expiry</th>
                                    <th class="p-2">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($preview['rows'] as $idx => $row)
                                    <tr wire:key="import-row-{{ $idx }}" class="border-b align-top {{ $row['row_class'] ?? '' }}">
                                        <td class="p-2 align-top">
                                            <input type="checkbox" class="checkbox" wire:model="selected.{{ $idx }}" aria-label="Select row {{ $idx + 1 }}">
                                        </td>
                                        <td class="whitespace-normal p-2 align-top">
                                            #{{ $row['source_row'] ?? ($idx + 1) }}
                                            <div class="text-muted-foreground">{{ $row['source_sheet'] ?? '' }}</div>
                                        </td>
                                        <td class="whitespace-normal p-2 align-top">
                                            <select wire:model="rowDocType.{{ $idx }}" class="select w-full" aria-label="Document type for row {{ $idx + 1 }}">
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
                                            <select wire:model="rowDept.{{ $idx }}" class="select w-full" aria-label="Department for row {{ $idx + 1 }}">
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
                                            <select wire:model="rowCompany.{{ $idx }}" class="select w-full" aria-label="Company for row {{ $idx + 1 }}">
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
                                                <span class="badge mt-1" data-variant="destructive">Already in DB (#{{ $row['duplicate_id'] }})</span>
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
                                            <select wire:model="rowStatus.{{ $idx }}" class="select w-full" aria-label="Status for row {{ $idx + 1 }}">
                                                <option value="PENGAJUAN" @selected(($rowStatus[$idx] ?? $row['status_proses'] ?? 'PENGAJUAN') === 'PENGAJUAN')>PENGAJUAN</option>
                                                <option value="BERJALAN" @selected(($rowStatus[$idx] ?? $row['status_proses'] ?? 'PENGAJUAN') === 'BERJALAN')>BERJALAN</option>
                                                <option value="SELESAI" @selected(($rowStatus[$idx] ?? $row['status_proses'] ?? 'PENGAJUAN') === 'SELESAI')>SELESAI</option>
                                                <option value="CANCELED" @selected(($rowStatus[$idx] ?? $row['status_proses'] ?? 'PENGAJUAN') === 'CANCELED')>CANCELED</option>
                                            </select>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="flex justify-end">
                    <button type="button" class="btn" wire:click="confirm" wire:loading.attr="disabled" wire:target="confirm">Confirm Import</button>
                </div>
            </div>
        </section>
    @endif
</div>
