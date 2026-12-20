<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="space-y-1">
            <h1 class="text-2xl font-semibold tracking-tight">Add Department</h1>
            <p class="text-sm text-muted-foreground">Create a department for grouping legal documents.</p>
        </div>
        <a href="{{ route('departments.index') }}" class="btn" data-variant="outline">Back to Departments</a>
    </div>

    <form wire:submit="save" class="max-w-2xl">
        <section class="card">
            <header class="border-b pb-4">
                <h2>Department details</h2>
            </header>
            <section class="space-y-4">
                <div class="space-y-1" role="group">
                    <label for="company_id">Company</label>
                    <select id="company_id" wire:model="company_id" class="select w-full">
                        <option value="">No company</option>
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
                    <label for="kode_dept">Department Code</label>
                    <input
                        id="kode_dept"
                        type="text"
                        wire:model="kode_dept"
                        class="input w-full"
                        maxlength="30"
                        required
                        placeholder="e.g. MHO"
                    >
                    @error('kode_dept')
                        <p role="alert" class="text-xs text-destructive">{{ $message }}</p>
                    @else
                        <p class="text-xs text-muted-foreground">Saved in uppercase. The department code cannot be changed after creation.</p>
                    @enderror
                </div>
                <div class="space-y-1" role="group">
                    <label for="nama_dept">Department Name</label>
                    <input
                        id="nama_dept"
                        type="text"
                        wire:model="nama_dept"
                        class="input w-full"
                        maxlength="120"
                        required
                        placeholder="e.g. Legal Operations"
                    >
                    @error('nama_dept')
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
                <a href="{{ route('departments.index') }}" class="btn" data-variant="outline">Cancel</a>
                <button type="submit" class="btn" wire:loading.attr="disabled" wire:target="save">Save Department</button>
            </footer>
        </section>
    </form>
</div>
