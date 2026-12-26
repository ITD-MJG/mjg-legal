<div class="space-y-5">
    <div class="space-y-1">
        <div class="text-xs text-muted-foreground">
            <a href="{{ route('settings.permissions.index') }}" class="underline-offset-2 hover:underline">Hak Akses</a>
            <span> / </span>
            <a href="{{ route('settings.permissions.show', ['permission' => $permission['id']]) }}" class="underline-offset-2 hover:underline">{{ $permission['name'] }}</a>
            <span> / Ubah</span>
        </div>
        <h1 class="text-2xl font-semibold tracking-tight">Ubah hak akses</h1>
    </div>

    <form wire:submit="save" class="max-w-2xl">
        <section class="card overflow-hidden py-0">
            <div class="space-y-5 p-4 md:p-5">
                <div class="space-y-1" role="group">
                    <label for="permission-name">Nama hak akses</label>
                    <input id="permission-name" type="text" wire:model="name" class="input w-full" required>
                    @error('name')
                        <p role="alert" class="text-xs text-destructive">{{ $message }}</p>
                    @enderror
                </div>

                <fieldset class="space-y-2">
                    <legend class="text-sm leading-none font-medium">Peran</legend>
                    <div class="grid gap-2 sm:grid-cols-2">
                        @foreach ($roleOptions as $role)
                            <div class="flex items-center gap-2 text-sm" wire:key="role-{{ $role['id'] }}">
                                <input
                                    id="permission-role-{{ $role['name'] }}"
                                    type="checkbox"
                                    class="checkbox"
                                    wire:model="roles"
                                    value="{{ $role['name'] }}"
                                >
                                <label for="permission-role-{{ $role['name'] }}" class="cursor-pointer text-sm font-normal">{{ $role['name'] }}</label>
                            </div>
                        @endforeach
                    </div>
                    @error('roles')
                        <p role="alert" class="text-xs text-destructive">{{ $message }}</p>
                    @enderror
                    @error('roles.*')
                        <p role="alert" class="text-xs text-destructive">{{ $message }}</p>
                    @enderror
                </fieldset>
            </div>
            <footer class="justify-end gap-2 border-t bg-transparent px-4 py-3 md:px-5">
                <a href="{{ route('settings.permissions.show', ['permission' => $permission['id']]) }}" class="btn" data-variant="outline">Batal</a>
                <button type="submit" class="btn" wire:loading.attr="disabled" wire:target="save">Simpan perubahan</button>
            </footer>
        </section>
    </form>
</div>
