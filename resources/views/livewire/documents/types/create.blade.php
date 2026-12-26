<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="space-y-1">
            <h1 class="text-2xl font-semibold tracking-tight">Tambah jenis dokumen</h1>
        </div>
    </div>

    <form wire:submit="save" class="max-w-2xl">
        <section class="card">
            <section class="space-y-4">
                @error('code')
                    <div role="group" class="field" data-invalid>
                        <label for="code">Kode dokumen</label>
                        <input
                            id="code"
                            type="text"
                            wire:model.blur="code"
                            maxlength="50"
                            placeholder="mis. CUSTOM_LICENSE"
                            aria-invalid="true"
                            aria-describedby="code-error"
                            required
                        >
                        <p id="code-error" role="alert">{{ $message }}</p>
                    </div>
                @else
                    <div role="group" class="field">
                        <label for="code">Kode dokumen</label>
                        <input id="code" type="text" wire:model.blur="code" maxlength="50" placeholder="mis. CUSTOM_LICENSE" required>
                        <p>Tidak dapat diubah setelah dibuat.</p>
                    </div>
                @enderror

                @error('title')
                    <div role="group" class="field" data-invalid>
                        <label for="title">Judul</label>
                        <input
                            id="title"
                            type="text"
                            wire:model="title"
                            maxlength="255"
                            placeholder="mis. Dokumen Lisensi Khusus"
                            aria-invalid="true"
                            aria-describedby="title-error"
                            required
                        >
                        <p id="title-error" role="alert">{{ $message }}</p>
                    </div>
                @else
                    <div role="group" class="field">
                        <label for="title">Judul</label>
                        <input id="title" type="text" wire:model="title" maxlength="255" placeholder="mis. Dokumen Lisensi Khusus" required>
                    </div>
                @enderror

                <div role="group" class="field" data-orientation="horizontal">
                    <input id="is_active" type="checkbox" role="switch" wire:model="is_active">
                    <label for="is_active" class="font-normal">Aktif</label>
                </div>
                @error('is_active')
                    <p role="alert" class="text-xs text-destructive">{{ $message }}</p>
                @enderror
            </section>
            <footer class="justify-end gap-2">
                <a href="{{ route('documents.types.index') }}" class="btn" data-variant="outline">Batal</a>
                <button type="submit" class="btn" wire:loading.attr="disabled" wire:target="save">Simpan jenis dokumen</button>
            </footer>
        </section>
    </form>
</div>
