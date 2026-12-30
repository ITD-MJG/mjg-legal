@php
    $draftingFields = [
        'requested_date',
        'review_sent_1',
        'review_received_1',
        'review_sent_2',
        'review_received_2',
        'approval_print_date',
        'approval_signed_mjg_date',
        'approval_sent_date',
        'archived_lac_date',
    ];
@endphp

<dialog
    id="note-modal"
    class="dialog"
    aria-labelledby="note-modal-title"
    x-data
    x-effect="$wire.activeModal === 'note' ? $el.open || $el.showModal() : $el.close()"
    x-on:close="$wire.activeModal === 'note' && $wire.closeModal()"
    wire:ignore.self
>
    <form class="sm:max-w-lg" wire:submit="saveNoteModal">
        <header>
            <h2 id="note-modal-title">Tambah catatan</h2>
        </header>
        <section class="space-y-3">
            <div class="space-y-1" role="group">
                <label for="catatan_baru">Catatan</label>
                <textarea id="catatan_baru" wire:model="noteForm.catatan_baru" autofocus class="textarea w-full" rows="3" required></textarea>
            </div>
            <div class="grid gap-3 md:grid-cols-2">
                <div class="space-y-1" role="group">
                    <label for="tanggal_input">Tanggal catatan</label>
                    <x-date-input id="tanggal_input" model="noteForm.tanggal_input" />
                </div>
                <div class="space-y-1" role="group">
                    <label for="new_expiry_date">Tanggal kedaluwarsa baru (opsional)</label>
                    <x-date-input id="new_expiry_date" model="noteForm.new_expiry_date" />
                </div>
            </div>
        </section>
        <footer>
            <button type="button" class="btn" data-variant="outline" wire:click="closeModal">Batal</button>
            <button type="submit" class="btn">Simpan catatan</button>
        </footer>
    </form>
</dialog>

<dialog
    id="drafting-dates-modal"
    class="dialog"
    aria-labelledby="drafting-dates-modal-title"
    x-data
    x-effect="$wire.activeModal === 'draft' ? $el.open || $el.showModal() : $el.close()"
    x-on:close="$wire.activeModal === 'draft' && $wire.closeModal()"
    wire:ignore.self
>
    <form class="sm:max-w-2xl" wire:submit="saveDraftingModal">
        <header>
            <h2 id="drafting-dates-modal-title">Perbarui tanggal draf</h2>
        </header>
        <section class="grid gap-4 md:grid-cols-2">
            @foreach ($draftingFields as $field)
                @php
                    $naValue = ! empty($draftingNa[$field]);
                    $isReview = \App\Enums\DraftingField::isReview($field);
                @endphp
                @if ($isReview)
                    <div class="space-y-1" role="group" wire:key="draft-{{ $modalUuid }}-{{ $field }}">
                        <div class="flex items-center justify-between gap-2">
                            <label for="{{ $field }}_0">{{ \App\Enums\DraftingField::from($field)->label() }}</label>
                            <div class="flex shrink-0 items-center gap-1 text-xs">
                                <input id="{{ $field }}_na" type="checkbox" wire:model.live="draftingNa.{{ $field }}" @checked($naValue)>
                                <label for="{{ $field }}_na" class="text-xs font-normal">N/A</label>
                            </div>
                        </div>
                        <div class="space-y-2">
                            @foreach ((array) ($draftingForm[$field] ?? ['']) as $i => $dateValue)
                                <div class="flex items-center gap-2" wire:key="draft-row-{{ $modalUuid }}-{{ $field }}-{{ $i }}">
                                    <x-date-input :id="$field.'_'.$i" :model="'draftingForm.'.$field.'.'.$i" :disabled="$naValue" :named-month="true" />
                                    <button type="button" class="btn px-2" data-variant="outline" data-size="sm" wire:click="removeDraftingDate('{{ $field }}', {{ $i }})" title="Hapus tanggal" aria-label="Hapus tanggal"><x-heroicon name="trash" class="size-4" /></button>
                                </div>
                            @endforeach
                            <button type="button" class="btn" data-variant="outline" data-size="sm" wire:click="addDraftingDate('{{ $field }}')" @disabled($naValue)>+ Tambah tanggal</button>
                        </div>
                    </div>
                @else
                    <div class="space-y-1" role="group" wire:key="draft-{{ $modalUuid }}-{{ $field }}">
                        <label for="{{ $field }}">{{ \App\Enums\DraftingField::from($field)->label() }}</label>
                        <div class="flex items-center gap-2">
                            @if (in_array($field, ['requested_date', 'archived_lac_date'], true))
                                <textarea id="{{ $field }}" wire:model="draftingForm.{{ $field }}" class="textarea w-full" rows="2" placeholder="dd/mm/yyyy" @disabled($naValue)></textarea>
                            @else
                                <input id="{{ $field }}" type="text" wire:model="draftingForm.{{ $field }}" class="input w-full" placeholder="dd/mm/yyyy" @disabled($naValue)>
                            @endif
                            <div class="flex shrink-0 items-center gap-1 text-xs">
                                <input id="{{ $field }}_na" type="checkbox" wire:model.live="draftingNa.{{ $field }}" @checked($naValue)>
                                <label for="{{ $field }}_na" class="text-xs font-normal">N/A</label>
                            </div>
                        </div>
                    </div>
                @endif
            @endforeach
        </section>
        <footer>
            <button type="button" class="btn" data-variant="outline" wire:click="closeModal">Batal</button>
            <button type="submit" class="btn">Simpan tanggal draf</button>
        </footer>
    </form>
</dialog>

<dialog
    id="document-number-modal"
    class="dialog"
    aria-labelledby="document-number-modal-title"
    x-data
    x-effect="$wire.activeModal === 'docno' ? $el.open || $el.showModal() : $el.close()"
    x-on:close="$wire.activeModal === 'docno' && $wire.closeModal()"
    wire:ignore.self
>
    <form class="sm:max-w-md" wire:submit="saveDocumentNumberModal">
        <header>
            <h2 id="document-number-modal-title">Isi nomor dokumen</h2>
        </header>
        <section class="space-y-3">
            <div class="space-y-1" role="group">
                <label for="document_number">Nomor dokumen</label>
                <input id="document_number" type="text" wire:model="documentNumberForm.document_number" class="input w-full" required autofocus>
            </div>
        </section>
        <footer>
            <button type="button" class="btn" data-variant="outline" wire:click="closeModal">Batal</button>
            <button type="submit" class="btn">Simpan nomor dokumen</button>
        </footer>
    </form>
</dialog>

<dialog
    id="department-modal"
    class="dialog"
    aria-labelledby="department-modal-title"
    @if ($activeModal === 'department') open @endif
>
    <form class="sm:max-w-md" wire:submit="saveDepartmentModal">
        <header>
            <h2 id="department-modal-title">Tambah departemen</h2>
        </header>
        <section class="space-y-3">
            <div class="space-y-1" role="group">
                <label for="kode_dept">Kode departemen</label>
                <input id="kode_dept" type="text" wire:model="departmentForm.kode_dept" class="input w-full" required>
            </div>
            <div class="space-y-1" role="group">
                <label for="nama_dept">Nama departemen</label>
                <input id="nama_dept" type="text" wire:model="departmentForm.nama_dept" class="input w-full" required>
            </div>
        </section>
        <footer>
            <button type="button" class="btn" data-variant="outline" wire:click="closeModal">Batal</button>
            <button type="submit" class="btn">Simpan departemen</button>
        </footer>
    </form>
</dialog>
