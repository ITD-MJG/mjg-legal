<section class="card print:hidden">
    <header class="border-b pb-4">
        <h2>Actions</h2>
    </header>
    <section class="grid gap-4 md:grid-cols-2">
        <form class="space-y-2" wire:submit="updateStatus">
            <div class="text-sm font-medium">Update Process Status</div>
            <select id="detail_status_proses" wire:model="statusForm.status_proses" class="select w-full" required>
                @foreach ($statusChoices as $statusChoice)
                    <option value="{{ $statusChoice }}" @selected(($statusForm['status_proses'] ?? '') === $statusChoice)>{{ $statusChoice }}</option>
                @endforeach
            </select>
            @error('status_proses') <p role="alert" class="text-xs text-destructive">{{ $message }}</p> @enderror
            <input id="detail_tanggal_selesai" type="text" wire:model="statusForm.tanggal_selesai" class="input w-full" placeholder="Tanggal selesai (dd/mm/yyyy)">
            @error('tanggal_selesai') <p role="alert" class="text-xs text-destructive">{{ $message }}</p> @enderror
            <textarea id="detail_catatan_status" wire:model="statusForm.catatan_status" class="textarea w-full" rows="2" placeholder="Status note"></textarea>
            @error('catatan_status') <p role="alert" class="text-xs text-destructive">{{ $message }}</p> @enderror
            <button type="submit" class="btn" wire:loading.attr="disabled" wire:target="updateStatus">Update Status</button>
        </form>

        <div class="space-y-4">
            @if ($permissions['canFillDocumentNumber'] ?? false)
                <form class="space-y-2" wire:submit="fillDocumentNumber">
                    <div class="text-sm font-medium">Fill Document Number</div>
                    <input id="detail_document_number" type="text" wire:model="documentNumberForm.document_number" class="input w-full" required>
                    @error('document_number') <p role="alert" class="text-xs text-destructive">{{ $message }}</p> @enderror
                    <button type="submit" class="btn" wire:loading.attr="disabled" wire:target="fillDocumentNumber">Save Document Number</button>
                </form>
            @endif

            <form class="space-y-2" wire:submit="storeNote">
                <div class="text-sm font-medium">Add Note</div>
                <textarea id="detail_catatan_baru" wire:model="noteForm.catatan_baru" class="textarea w-full" rows="2" required></textarea>
                @error('catatan_baru') <p role="alert" class="text-xs text-destructive">{{ $message }}</p> @enderror
                <div class="grid gap-2 sm:grid-cols-2">
                    <input id="detail_tanggal_input" type="text" wire:model="noteForm.tanggal_input" class="input w-full" placeholder="dd/mm/yyyy">
                    <input id="detail_new_expiry_date" type="text" wire:model="noteForm.new_expiry_date" class="input w-full" placeholder="New expiry (optional)">
                </div>
                @error('tanggal_input') <p role="alert" class="text-xs text-destructive">{{ $message }}</p> @enderror
                @error('new_expiry_date') <p role="alert" class="text-xs text-destructive">{{ $message }}</p> @enderror
                <button type="submit" class="btn" wire:loading.attr="disabled" wire:target="storeNote">Save Note</button>
            </form>

            <form class="space-y-2" wire:submit="storeFile">
                @include('livewire.documents.partials.file-upload')
                <button type="submit" class="btn" wire:loading.attr="disabled" wire:target="storeFile">Upload File</button>
            </form>

            <button
                type="button"
                class="btn"
                data-variant="destructive"
                wire:click="delete"
                wire:confirm="Delete this document?"
            >Delete Document</button>
        </div>

        @if ($docType === 'DRAFTING_REVIEW')
            <form class="space-y-3 md:col-span-2" wire:submit="updateDraftingDates">
                <div class="text-sm font-medium">Update Drafting Dates</div>
                <div class="grid gap-3 md:grid-cols-2">
                    @foreach ($draftingFields as $field)
                        <div class="space-y-1" role="group">
                            <label for="detail_{{ $field }}" class="text-xs">{{ ucwords(str_replace('_', ' ', $field)) }}</label>
                            <div class="flex items-center gap-2">
                                <input
                                    id="detail_{{ $field }}"
                                    type="text"
                                    wire:model="draftingForm.{{ $field }}"
                                    class="input w-full"
                                    placeholder="dd/mm/yyyy"
                                    @disabled(! empty($draftingNa[$field]))
                                >
                                <div class="flex items-center gap-1 text-xs">
                                    <input
                                        id="detail_{{ $field }}_na"
                                        type="checkbox"
                                        wire:model.live="draftingNa.{{ $field }}"
                                        @checked(! empty($draftingNa[$field]))
                                    >
                                    <label for="detail_{{ $field }}_na" class="text-xs font-normal">N/A</label>
                                </div>
                            </div>
                            @error($field) <p role="alert" class="text-xs text-destructive">{{ $message }}</p> @enderror
                        </div>
                    @endforeach
                </div>
                @error('form_of_agreement') <p role="alert" class="text-xs text-destructive">{{ $message }}</p> @enderror
                <button type="submit" class="btn" wire:loading.attr="disabled" wire:target="updateDraftingDates">Save Drafting Dates</button>
            </form>
        @endif
    </section>
</section>
