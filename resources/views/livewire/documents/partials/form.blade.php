<div class="space-y-3">
    @php $isDrafting = $doc_type === 'DRAFTING_REVIEW'; @endphp
    @if ($errors->any())
        <div role="alert" class="rounded-lg border border-destructive/40 bg-destructive/5 px-3 py-2 text-sm text-destructive">
            {{ $errors->first() }}
        </div>
    @endif
    <section class="card">
        <header class="border-b pb-4">
            <h2>Document Information</h2>
        </header>
        <section class="grid gap-4 md:grid-cols-2">
            <div @class(['grid items-start gap-4 md:col-span-2', $this->showsDepartment() ? 'md:grid-cols-[minmax(0,3fr)_minmax(0,2fr)_minmax(0,2fr)]' : 'md:grid-cols-2'])>
                <div class="space-y-1" role="group">
                    <label for="doc_type">Document Type <span class="text-destructive">*</span></label>
                    @if ($isEdit)
                        <div class="flex min-h-8 w-full items-center rounded-lg border border-input bg-transparent px-2.5 py-1 text-base md:text-sm">{{ $typeLabel }}</div>
                        <div class="mt-1"><x-document-type-badge :label="$typeLabel ?: $doc_type" /></div>
                    @else
                        <select id="doc_type" wire:model.live="doc_type" class="select w-full" required>
                            @foreach ($documentTypeOptions as $code => $title)
                                <option value="{{ $code }}" @selected($doc_type === $code)>{{ $title }}</option>
                            @endforeach
                        </select>
                    @endif
                    @error('doc_type') <p role="alert" class="text-xs text-destructive">{{ $message }}</p> @enderror
                </div>

                <div class="space-y-1" role="group">
                    <label for="company_name">Company</label>
                    <select id="company_name" wire:model.live="company_name" class="select w-full">
                        <option value="">-- Select Company --</option>
                        @php $companyInList = in_array($company_name, $companyOptions, true); @endphp
                        @if ($company_name !== '' && $company_name !== 'OTHER' && ! $companyInList)
                            <option value="{{ $company_name }}" selected>{{ $company_name }}</option>
                        @endif
                        @foreach ($companyOptions as $company)
                            <option value="{{ $company }}" @selected($company_name === $company)>{{ $company }}</option>
                        @endforeach
                        <option value="OTHER" @selected($company_name === 'OTHER')>+ Other Company...</option>
                    </select>
                    @if ($company_name === 'OTHER')
                        <input id="custom_company" type="text" wire:model="custom_company" class="input w-full" placeholder="Company name">
                    @endif
                </div>

                @if ($this->showsDepartment())
                    <div class="space-y-1" role="group">
                        <label for="department">Department <span class="text-destructive">*</span></label>
                        <select id="department" wire:model.live="department" class="select w-full" required>
                            <option value="">-- Select Department --</option>
                            @foreach ($departments as $dept)
                                <option value="{{ $dept['kode_dept'] ?? '' }}" @selected($department === ($dept['kode_dept'] ?? ''))>{{ $dept['kode_dept'] ?? '' }} - {{ $dept['nama_dept'] ?? '' }}</option>
                            @endforeach
                            @if ($permissions['canManageDepartments'] ?? false)
                                <option value="OTHER" @selected($department === 'OTHER')>+ Add Another Department...</option>
                            @endif
                        </select>
                        @if ($department === 'OTHER' && ($permissions['canManageDepartments'] ?? false))
                            <input id="custom_dept" type="text" wire:model="custom_dept" class="input w-full" placeholder="New department code/name" required>
                        @endif
                        @error('department') <p role="alert" class="text-xs text-destructive">{{ $message }}</p> @enderror
                    </div>
                @endif
            </div>

            <div class="space-y-1" role="group">
                <label for="no_urut_dokumen">No. Urut Dokumen <span class="text-destructive">*</span></label>
                <input id="no_urut_dokumen" type="number" wire:model="no_urut_dokumen" class="input w-full" required>
                @error('no_urut_dokumen') <p role="alert" class="text-xs text-destructive">{{ $message }}</p> @enderror
            </div>

            @if (! $isEdit)
                <div class="space-y-1" role="group">
                    <label for="tanggal_input">Tanggal Input</label>
                    <x-date-input id="tanggal_input" model="tanggal_input" />
                </div>
            @endif

            {{-- New documents follow the workflow; Edit is for manual corrections. --}}
            @if ($isEdit)
                <div class="space-y-1" role="group">
                    <label>Status <span class="text-destructive">*</span></label>
                    <div class="flex flex-wrap gap-3 pt-2">
                        @foreach ($isDrafting ? ['PENGAJUAN', 'BERJALAN', 'SELESAI', 'CANCELED'] : ['PENGAJUAN', 'BERJALAN', 'SELESAI'] as $status)
                            <label class="flex items-center gap-2 text-sm">
                                <input type="radio" wire:model.live="status_proses" value="{{ $status }}" name="status_proses" @checked($status_proses === $status)> {{ $status }}
                            </label>
                        @endforeach
                    </div>
                </div>

                @if ($status_proses === 'SELESAI')
                    <div class="space-y-1" role="group">
                        <label for="tanggal_selesai">Tanggal Selesai</label>
                        <input id="tanggal_selesai" type="text" wire:model="tanggal_selesai" class="input w-full" placeholder="dd/mm/yyyy">
                    </div>
                @endif
            @endif

            <div class="space-y-1 md:col-span-2" role="group">
                <label for="document_title">Document Title <span class="text-destructive">*</span></label>
                <input id="document_title" type="text" wire:model="document_title" class="input w-full" placeholder="e.g., Deed of Board Appointment / Confidential Disclosure Agreement" required>
                @error('document_title') <p role="alert" class="text-xs text-destructive">{{ $message }}</p> @enderror
            </div>

            <div class="space-y-1" role="group">
                <label for="document_number">Document Number</label>
                @if ($isDrafting)
                    <textarea id="document_number" wire:model="document_number" class="textarea w-full" rows="3" @readonly(! ($permissions['canFillDocumentNumber'] ?? false)) placeholder="{{ $suggestedChildDocNo ?: 'Generated after review' }}"></textarea>
                @else
                    <input id="document_number" type="text" wire:model="document_number" class="input w-full" placeholder="N/A">
                @endif
            </div>

            <div class="space-y-1" role="group">
                <label for="issued_by">Issued By</label>
                <input id="issued_by" type="text" wire:model="issued_by" class="input w-full">
            </div>

            <div class="grid gap-4 md:col-span-2 md:grid-cols-3">
                <div class="space-y-1" role="group">
                    <label for="principal_name">Principal Name</label>
                    <input id="principal_name" type="text" wire:model="principal_name" class="input w-full">
                </div>

                <div class="space-y-1" role="group">
                    <label for="customer">Customer</label>
                    <input id="customer" type="text" wire:model="customer" class="input w-full" @required($isDrafting)>
                </div>

                <div class="space-y-1" role="group">
                    <label for="serial_number">Serial Number</label>
                    <input id="serial_number" type="text" wire:model="serial_number" class="input w-full">
                </div>
            </div>

            <div class="space-y-1 md:col-span-2" role="group">
                <label for="product_description">Product Description</label>
                <textarea id="product_description" wire:model="product_description" class="textarea w-full" rows="2" @required($isDrafting)></textarea>
            </div>
        </section>
    </section>
</div>
