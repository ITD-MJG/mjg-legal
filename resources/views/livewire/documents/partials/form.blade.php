<div class="space-y-3">
    @php
        $isDrafting = $doc_type === 'DRAFTING_REVIEW';
        $showsType = $isEdit || ! ($fixedType ?? false);
    @endphp
    @if ($errors->any())
        <div role="alert" class="rounded-lg border border-destructive/40 bg-destructive/5 px-3 py-2 text-sm text-destructive">
            {{ $errors->first() }}
        </div>
    @endif
    <section class="card">
        <header class="border-b pb-4">
            <h2>Informasi dokumen</h2>
        </header>
        <section class="grid gap-4 md:grid-cols-2">
            <div @class(['grid items-start gap-4 md:col-span-2', match (true) {
                $showsType && $this->showsDepartment() => 'md:grid-cols-[minmax(0,3fr)_minmax(0,2fr)_minmax(0,2fr)]',
                $showsType || $this->showsDepartment() => 'md:grid-cols-2',
                default => '',
            }])>
                @if ($showsType)
                <div class="space-y-1" role="group">
                    <label for="doc_type">Jenis dokumen <span class="text-destructive">*</span></label>
                    @if ($isEdit)
                        <div class="flex min-h-8 w-full items-center rounded-lg border border-input bg-transparent px-2.5 py-1 text-base md:text-sm">{{ $typeLabel }}</div>
                    @else
                        <select id="doc_type" wire:model.live="doc_type" class="select w-full" required>
                            @foreach ($documentTypeOptions as $code => $title)
                                <option value="{{ $code }}" @selected($doc_type === $code)>{{ $title }}</option>
                            @endforeach
                        </select>
                    @endif
                    @error('doc_type') <p role="alert" class="text-xs text-destructive">{{ $message }}</p> @enderror
                </div>
                @endif

                <div class="space-y-1" role="group">
                    <label for="company_name">Perusahaan</label>
                    {{-- basecoat owns this markup after init, hence wire:ignore. Typing empties the hidden value, so leaving without picking restores the last choice. --}}
                    <div class="combobox w-full" data-auto-highlight="true" wire:key="company-{{ $drafting_review_id ?? '' }}" wire:ignore x-data
                        x-on:change="if ($event.detail) $wire.set('company_name', $event.detail.value)"
                        x-on:focusout="
                            if ($el.contains($event.relatedTarget) || $el.querySelector('input[type=hidden]').value) return;
                            if ($el.querySelector('[role=combobox]').value.trim()) $el.value = $wire.company_name;
                            else $wire.set('company_name', '');
                        ">
                        <input id="company_name" type="text" role="combobox" class="input w-full pr-8" placeholder="-- Pilih perusahaan --" autocomplete="off" aria-autocomplete="list" aria-expanded="false" aria-controls="company_listbox" x-on:keydown.enter.prevent>
                        <svg class="top-1/2 right-2.5 size-4 -translate-y-1/2 text-muted-foreground" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                        <div data-popover aria-hidden="true">
                            <div id="company_listbox" role="listbox" data-empty="Perusahaan tidak ditemukan.">
                                {{-- A stored name missing from the list stays selectable, so editing never drops it. --}}
                                @foreach (array_unique(array_filter([...$companyOptions, $company_name])) as $company)
                                    <div role="option" data-value="{{ $company }}">{{ $company }}</div>
                                @endforeach
                            </div>
                        </div>
                        <input type="hidden" value="{{ $company_name }}">
                    </div>
                </div>

                @if ($this->showsDepartment())
                    <div class="space-y-1" role="group">
                        <label for="department">Departemen <span class="text-destructive">*</span></label>
                        <select id="department" wire:model.live="department" class="select w-full" required>
                            <option value="">-- Pilih departemen --</option>
                            @foreach ($departments as $dept)
                                <option value="{{ $dept['kode_dept'] ?? '' }}" @selected($department === ($dept['kode_dept'] ?? ''))>{{ $dept['kode_dept'] ?? '' }} - {{ $dept['nama_dept'] ?? '' }}</option>
                            @endforeach
                            @if ($permissions['canManageDepartments'] ?? false)
                                <option value="OTHER" @selected($department === 'OTHER')>+ Tambah departemen lain...</option>
                            @endif
                        </select>
                        @if ($department === 'OTHER' && ($permissions['canManageDepartments'] ?? false))
                            <input id="custom_dept" type="text" wire:model="custom_dept" class="input w-full" placeholder="Kode/nama departemen baru" required>
                        @endif
                        @error('department') <p role="alert" class="text-xs text-destructive">{{ $message }}</p> @enderror
                    </div>
                @endif
            </div>

            <div class="space-y-1" role="group">
                <label for="no_urut_dokumen">No. urut dokumen <span class="text-destructive">*</span></label>
                <input id="no_urut_dokumen" type="number" wire:model="no_urut_dokumen" class="input w-full" required>
                @error('no_urut_dokumen') <p role="alert" class="text-xs text-destructive">{{ $message }}</p> @enderror
            </div>

            @if (! $isEdit)
                <div class="space-y-1" role="group">
                    <label for="tanggal_input">Tanggal input</label>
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
                                <input type="radio" wire:model.live="status_proses" value="{{ $status }}" name="status_proses" @checked($status_proses === $status)> {{ \App\Enums\ProcessStatus::from($status)->label() }}
                            </label>
                        @endforeach
                    </div>
                </div>

                @if ($status_proses === 'SELESAI')
                    <div class="space-y-1" role="group">
                        <label for="tanggal_selesai">Tanggal selesai</label>
                        <input id="tanggal_selesai" type="text" wire:model="tanggal_selesai" class="input w-full" placeholder="dd/mm/yyyy">
                    </div>
                @endif
            @endif

            <div class="space-y-1 md:col-span-2" role="group">
                <label for="document_title">Judul dokumen <span class="text-destructive">*</span></label>
                <input id="document_title" type="text" wire:model="document_title" class="input w-full" placeholder="mis. Akta Pengangkatan Direksi / Perjanjian Kerahasiaan" required>
                @error('document_title') <p role="alert" class="text-xs text-destructive">{{ $message }}</p> @enderror
            </div>

            <div class="space-y-1" role="group">
                <label for="document_number">Nomor dokumen</label>
                @if ($isDrafting)
                    <textarea id="document_number" wire:model="document_number" class="textarea w-full" rows="3" @readonly(! ($permissions['canFillDocumentNumber'] ?? false)) placeholder="{{ $suggestedChildDocNo ?: 'Dibuat setelah review' }}"></textarea>
                @else
                    <input id="document_number" type="text" wire:model="document_number" class="input w-full" placeholder="N/A">
                @endif
            </div>

            <div class="space-y-1" role="group">
                <label for="issued_by">Diterbitkan oleh</label>
                <input id="issued_by" type="text" wire:model="issued_by" class="input w-full">
            </div>

            <div class="grid gap-4 md:col-span-2 md:grid-cols-3">
                <div class="space-y-1" role="group">
                    <label for="principal_name">Nama principal</label>
                    <input id="principal_name" type="text" wire:model="principal_name" class="input w-full">
                </div>

                <div class="space-y-1" role="group">
                    <label for="customer">Pelanggan</label>
                    <input id="customer" type="text" wire:model="customer" class="input w-full" @required($isDrafting)>
                </div>

                <div class="space-y-1" role="group">
                    <label for="serial_number">Nomor seri</label>
                    <input id="serial_number" type="text" wire:model="serial_number" class="input w-full">
                </div>
            </div>

            <div class="space-y-1 md:col-span-2" role="group">
                <label for="product_description">Deskripsi produk</label>
                <textarea id="product_description" wire:model="product_description" class="textarea w-full" rows="2" @required($isDrafting)></textarea>
            </div>
        </section>
    </section>
</div>
