<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="space-y-1">
            <h1 class="text-2xl font-semibold tracking-tight">Edit Company</h1>
            <p class="text-sm text-muted-foreground">Update company information for {{ $company->kode_company }}.</p>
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
                    <input id="kode_company" type="text" value="{{ $company->kode_company }}" class="input w-full" disabled>
                    <p class="text-xs text-muted-foreground">The company code cannot be changed because it is used by existing records.</p>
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
                    >
                    @error('deskripsi')
                        <p role="alert" class="text-xs text-destructive">{{ $message }}</p>
                    @enderror
                </div>
            </section>
            <footer class="justify-end gap-2">
                <a href="{{ route('companies.index') }}" class="btn" data-variant="outline">Cancel</a>
                <button type="submit" class="btn" wire:loading.attr="disabled" wire:target="save">Update Company</button>
            </footer>
        </section>
    </form>
</div>
