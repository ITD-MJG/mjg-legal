<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="space-y-1">
            <h1 class="text-2xl font-semibold tracking-tight">Add Company</h1>
            <p class="text-sm text-muted-foreground">Create a company to group its departments and legal documents.</p>
        </div>
        <a href="{{ route('companies.index') }}" class="btn" data-variant="outline">Back to Companies</a>
    </div>

    <form wire:submit="save" class="max-w-2xl">
        <section class="card">
            <header class="border-b pb-4">
                <h2>Company details</h2>
            </header>
            <section class="space-y-4">
                <div class="space-y-1" role="group">
                    <label for="kode_company">Company Code</label>
                    <input
                        id="kode_company"
                        type="text"
                        wire:model="kode_company"
                        class="input w-full"
                        maxlength="30"
                        required
                        placeholder="e.g. MJG"
                    >
                    @error('kode_company')
                        <p role="alert" class="text-xs text-destructive">{{ $message }}</p>
                    @else
                        <p class="text-xs text-muted-foreground">Saved in uppercase. The company code cannot be changed after creation.</p>
                    @enderror
                </div>
                <div class="space-y-1" role="group">
                    <label for="nama_company">Company Name</label>
                    <input
                        id="nama_company"
                        type="text"
                        wire:model="nama_company"
                        class="input w-full"
                        maxlength="120"
                        required
                        placeholder="e.g. Medquest Jaya Global"
                    >
                    @error('nama_company')
                        <p role="alert" class="text-xs text-destructive">{{ $message }}</p>
                    @enderror
                </div>
                <div class="space-y-1" role="group">
                    <label for="deskripsi">Description</label>
                    <input
                        id="deskripsi"
                        type="text"
                        wire:model="deskripsi"
                        class="input w-full"
                        maxlength="255"
                        placeholder="Optional short description"
                    >
                    @error('deskripsi')
                        <p role="alert" class="text-xs text-destructive">{{ $message }}</p>
                    @enderror
                </div>
            </section>
            <footer class="justify-end gap-2">
                <a href="{{ route('companies.index') }}" class="btn" data-variant="outline">Cancel</a>
                <button type="submit" class="btn" wire:loading.attr="disabled" wire:target="save">Save Company</button>
            </footer>
        </section>
    </form>
</div>
