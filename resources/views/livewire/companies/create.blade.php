<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="space-y-1">
            <h1 class="text-2xl font-semibold tracking-tight">Tambah perusahaan</h1>
        </div>
    </div>

    <form wire:submit="save" class="max-w-2xl">
        <section class="card">
            <section class="space-y-4">
                <div class="space-y-1" role="group">
                    <label for="kode_company">Kode perusahaan</label>
                    <input
                        id="kode_company"
                        type="text"
                        wire:model="kode_company"
                        class="input w-full"
                        maxlength="30"
                        required
                        placeholder="mis. MJG"
                    >
                    @error('kode_company')
                        <p role="alert" class="text-xs text-destructive">{{ $message }}</p>
                    @else
                        <p class="text-xs text-muted-foreground">Tidak dapat diubah setelah dibuat.</p>
                    @enderror
                </div>
                <div class="space-y-1" role="group">
                    <label for="nama_company">Nama perusahaan</label>
                    <input
                        id="nama_company"
                        type="text"
                        wire:model="nama_company"
                        class="input w-full"
                        maxlength="120"
                        required
                        placeholder="mis. Medquest Jaya Global"
                    >
                    @error('nama_company')
                        <p role="alert" class="text-xs text-destructive">{{ $message }}</p>
                    @enderror
                </div>
                <div class="space-y-1" role="group">
                    <label for="deskripsi">Deskripsi</label>
                    <input
                        id="deskripsi"
                        type="text"
                        wire:model="deskripsi"
                        class="input w-full"
                        maxlength="255"
                    >
                    @error('deskripsi')
                        <p role="alert" class="text-xs text-destructive">{{ $message }}</p>
                    @enderror
                </div>
            </section>
            <footer class="justify-end gap-2">
                <a href="{{ route('companies.index') }}" class="btn" data-variant="outline">Batal</a>
                <button type="submit" class="btn" wire:loading.attr="disabled" wire:target="save">Simpan perusahaan</button>
            </footer>
        </section>
    </form>
</div>
