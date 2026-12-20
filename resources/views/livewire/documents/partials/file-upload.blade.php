<div class="space-y-2" role="group">
    <label for="file_dokumen">Upload Document File</label>
    <input id="file_dokumen" type="file" wire:model="file_dokumen" class="input w-full" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx">
    @error('file_dokumen') <p role="alert" class="text-xs text-destructive">{{ $message }}</p> @enderror
</div>
