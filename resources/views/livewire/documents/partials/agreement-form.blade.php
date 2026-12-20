<section class="card">
    <header class="border-b pb-4">
        <h2>Validity &amp; Notes</h2>
    </header>
    <section class="grid gap-4 md:grid-cols-2">
        <div class="space-y-1" role="group">
            <label for="effective_date">Effective Date</label>
            <div class="flex items-center gap-2">
                <input id="effective_date" type="text" wire:model="effective_date" class="input w-full" placeholder="dd/mm/yyyy" @disabled($effective_date_na)>
                <div class="flex shrink-0 items-center gap-1 text-xs">
                    <input id="effective_date_na" type="checkbox" wire:model.live="effective_date_na" @checked($effective_date_na)>
                    <label for="effective_date_na" class="text-xs font-normal">N/A</label>
                </div>
            </div>
        </div>
        <div class="space-y-1" role="group">
            <label for="expiry_date">Expiry Date @if ($doc_type !== 'DRAFTING_REVIEW')<span class="text-destructive">*</span>@endif</label>
            <div class="flex items-center gap-2">
                <input id="expiry_date" type="text" wire:model="expiry_date" class="input w-full" placeholder="dd/mm/yyyy" @disabled($expiry_date_na) @required($doc_type !== 'DRAFTING_REVIEW' && ! $expiry_date_na)>
                <div class="flex shrink-0 items-center gap-1 text-xs">
                    <input id="expiry_date_na" type="checkbox" wire:model.live="expiry_date_na" @checked($expiry_date_na)>
                    <label for="expiry_date_na" class="text-xs font-normal">N/A</label>
                </div>
            </div>
            @error('expiry_date') <p role="alert" class="text-xs text-destructive">{{ $message }}</p> @enderror
        </div>
        @if ($isEdit)
            <div class="space-y-1" role="group">
                <label for="created_by_log">Created By Log</label>
                <input id="created_by_log" type="text" wire:model="created_by_log" class="input w-full">
                <div class="mt-2 flex items-center gap-2 text-sm">
                    <input id="append_my_stamp" type="checkbox" wire:model="append_my_stamp" @checked($append_my_stamp)>
                    <label for="append_my_stamp" class="font-normal">Append my stamp</label>
                </div>
            </div>
        @endif
        <div class="space-y-1 md:col-span-2" role="group">
            <label for="note">Note</label>
            <textarea id="note" wire:model="note" class="textarea w-full" rows="3"></textarea>
            <div class="mt-2 flex items-center gap-2 text-sm">
                <input id="prefix_date_note" type="checkbox" wire:model="prefix_date_note" @checked($prefix_date_note)>
                <label for="prefix_date_note" class="font-normal">Add date prefix to note</label>
            </div>
        </div>
        <div class="space-y-1" role="group">
            <label for="file_dokumen">Document File</label>
            <input id="file_dokumen" type="file" wire:model="file_dokumen" class="input w-full" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx">
            @error('file_dokumen') <p role="alert" class="text-xs text-destructive">{{ $message }}</p> @enderror
        </div>
    </section>
</section>
