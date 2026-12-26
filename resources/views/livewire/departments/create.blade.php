<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="space-y-1">
            <h1 class="text-2xl font-semibold tracking-tight">Tambah departemen</h1>
        </div>
    </div>

    <form wire:submit="save" class="max-w-2xl">
        <section class="card">
            <section class="space-y-4">
                <div class="space-y-1" role="group">
                    <label for="company_id">Perusahaan</label>
                    <select id="company_id" wire:model="company_id" class="select w-full">
                        <option value="">Tanpa perusahaan</option>
                        @foreach ($companies as $company)
                            <option value="{{ $company['id'] }}" @selected((string) $company_id === (string) $company['id'])>
                                {{ $company['kode_company'] }} — {{ $company['nama_company'] }}
                            </option>
                        @endforeach
                    </select>
                    @error('company_id')
                        <p role="alert" class="text-xs text-destructive">{{ $message }}</p>
                    @enderror
                </div>
                <div class="space-y-1" role="group">
                    <label for="kode_dept">Kode departemen</label>
                    <input
                        id="kode_dept"
                        type="text"
                        wire:model="kode_dept"
                        class="input w-full"
                        maxlength="30"
                        required
                        placeholder="mis. MHO"
                    >
                    @error('kode_dept')
                        <p role="alert" class="text-xs text-destructive">{{ $message }}</p>
                    @else
                        <p class="text-xs text-muted-foreground">Tidak dapat diubah setelah dibuat.</p>
                    @enderror
                </div>
                <div class="space-y-1" role="group">
                    <label for="nama_dept">Nama departemen</label>
                    <input
                        id="nama_dept"
                        type="text"
                        wire:model="nama_dept"
                        class="input w-full"
                        maxlength="120"
                        required
                        placeholder="mis. Legal Operations"
                    >
                    @error('nama_dept')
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
                <a href="{{ route('departments.index') }}" class="btn" data-variant="outline">Batal</a>
                <button type="submit" class="btn" wire:loading.attr="disabled" wire:target="save">Simpan departemen</button>
            </footer>
        </section>
    </form>
</div>
