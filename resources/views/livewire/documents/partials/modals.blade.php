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
    id="status-modal"
    class="dialog"
    aria-labelledby="status-modal-title"
    @if ($activeModal === 'status') open @endif
>
    <form class="sm:max-w-lg" wire:submit="saveStatusModal">
        <header>
            <h2 id="status-modal-title">Update Process Status</h2>
        </header>
        <section class="space-y-3">
            <div class="space-y-1" role="group">
                <label for="status_proses">Status</label>
                <select id="status_proses" wire:model="statusForm.status_proses" class="select w-full" required>
                    @foreach ($statusChoices as $choice)
                        <option value="{{ $choice }}" @selected(($statusForm['status_proses'] ?? '') === $choice)>{{ $choice }}</option>
                    @endforeach
                </select>
            </div>
            <div class="space-y-1" role="group">
                <label for="tanggal_selesai">Tanggal Selesai</label>
                <input id="tanggal_selesai" type="text" wire:model="statusForm.tanggal_selesai" class="input w-full" placeholder="dd/mm/yyyy">
            </div>
            <div class="space-y-1" role="group">
                <label for="catatan_status">Note</label>
                <textarea id="catatan_status" wire:model="statusForm.catatan_status" class="textarea w-full" rows="2"></textarea>
            </div>
        </section>
        <footer>
            <button type="button" class="btn" data-variant="outline" wire:click="closeModal">Cancel</button>
            <button type="submit" class="btn">Update Status</button>
        </footer>
    </form>
</dialog>

<dialog
    id="note-modal"
    class="dialog"
    aria-labelledby="note-modal-title"
    @if ($activeModal === 'note') open @endif
>
    <form class="sm:max-w-lg" wire:submit="saveNoteModal">
        <header>
            <h2 id="note-modal-title">Add Note</h2>
        </header>
        <section class="space-y-3">
            <div class="space-y-1" role="group">
                <label for="catatan_baru">Note</label>
                <textarea id="catatan_baru" wire:model="noteForm.catatan_baru" class="textarea w-full" rows="3" required></textarea>
            </div>
            <div class="grid gap-3 md:grid-cols-2">
                <div class="space-y-1" role="group">
                    <label for="tanggal_input">Note Date</label>
                    <input id="tanggal_input" type="text" wire:model="noteForm.tanggal_input" class="input w-full" placeholder="dd/mm/yyyy">
                </div>
                <div class="space-y-1" role="group">
                    <label for="new_expiry_date">New Expiry Date (optional)</label>
                    <input id="new_expiry_date" type="text" wire:model="noteForm.new_expiry_date" class="input w-full" placeholder="dd/mm/yyyy">
                </div>
            </div>
        </section>
        <footer>
            <button type="button" class="btn" data-variant="outline" wire:click="closeModal">Cancel</button>
            <button type="submit" class="btn">Save Note</button>
        </footer>
    </form>
</dialog>

<dialog
    id="drafting-dates-modal"
    class="dialog"
    aria-labelledby="drafting-dates-modal-title"
    @if ($activeModal === 'draft') open @endif
>
    <form class="sm:max-w-2xl" wire:submit="saveDraftingModal">
        <header>
            <h2 id="drafting-dates-modal-title">Update Drafting Dates</h2>
        </header>
        <section class="grid gap-3 md:grid-cols-2">
            @foreach ($draftingFields as $field)
                <div class="space-y-1" role="group">
                    <label for="{{ $field }}" class="text-xs">{{ str_replace('_', ' ', $field) }}</label>
                    <div class="flex items-center gap-2">
                        <input
                            id="{{ $field }}"
                            type="text"
                            wire:model="draftingForm.{{ $field }}"
                            class="input w-full"
                            placeholder="dd/mm/yyyy"
                            @disabled(! empty($draftingNa[$field]))
                        >
                        <div class="flex items-center gap-1 text-xs">
                            <input
                                id="{{ $field }}_na"
                                type="checkbox"
                                wire:model="draftingNa.{{ $field }}"
                            >
                            <label for="{{ $field }}_na" class="text-xs font-normal">N/A</label>
                        </div>
                    </div>
                </div>
            @endforeach
        </section>
        <footer>
            <button type="button" class="btn" data-variant="outline" wire:click="closeModal">Cancel</button>
            <button type="submit" class="btn">Save Drafting Dates</button>
        </footer>
    </form>
</dialog>

<dialog
    id="document-number-modal"
    class="dialog"
    aria-labelledby="document-number-modal-title"
    @if ($activeModal === 'docno') open @endif
>
    <form class="sm:max-w-md" wire:submit="saveDocumentNumberModal">
        <header>
            <h2 id="document-number-modal-title">Fill Document Number</h2>
        </header>
        <section class="space-y-3">
            <div class="space-y-1" role="group">
                <label for="document_number">Document Number</label>
                <input id="document_number" type="text" wire:model="documentNumberForm.document_number" class="input w-full" required>
            </div>
        </section>
        <footer>
            <button type="button" class="btn" data-variant="outline" wire:click="closeModal">Cancel</button>
            <button type="submit" class="btn">Save Document Number</button>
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
            <h2 id="department-modal-title">Add Department</h2>
        </header>
        <section class="space-y-3">
            <div class="space-y-1" role="group">
                <label for="kode_dept">Department Code</label>
                <input id="kode_dept" type="text" wire:model="departmentForm.kode_dept" class="input w-full" required>
            </div>
            <div class="space-y-1" role="group">
                <label for="nama_dept">Department Name</label>
                <input id="nama_dept" type="text" wire:model="departmentForm.nama_dept" class="input w-full" required>
            </div>
        </section>
        <footer>
            <button type="button" class="btn" data-variant="outline" wire:click="closeModal">Cancel</button>
            <button type="submit" class="btn">Save Department</button>
        </footer>
    </form>
</dialog>
