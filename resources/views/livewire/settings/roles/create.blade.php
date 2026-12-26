<div class="space-y-5">
    <div class="space-y-1">
        <div class="text-xs text-muted-foreground">
            <a href="{{ route('settings.roles.index') }}" class="underline-offset-2 hover:underline">Peran</a>
            <span> / Tambah</span>
        </div>
        <h1 class="text-2xl font-semibold tracking-tight">Tambah peran</h1>
    </div>

    <form wire:submit="save" class="max-w-2xl">
        <section class="card overflow-hidden py-0">
            <div class="space-y-5 p-4 md:p-5">
                <div class="space-y-1" role="group">
                    <label for="role-name">Nama peran</label>
                    <input id="role-name" type="text" wire:model="name" class="input w-full" required>
                    @error('name')
                        <p role="alert" class="text-xs text-destructive">{{ $message }}</p>
                    @enderror
                </div>

                <fieldset class="space-y-2">
                    <legend class="text-sm leading-none font-medium">Hak Akses</legend>
                    <div class="grid gap-2 sm:grid-cols-2">
                        @foreach ($permissionOptions as $permission)
                            <div class="flex items-center gap-2 text-sm" wire:key="permission-{{ $permission['id'] }}">
                                <input
                                    id="role-permission-{{ $permission['name'] }}"
                                    type="checkbox"
                                    class="checkbox"
                                    wire:model="permissions"
                                    value="{{ $permission['name'] }}"
                                >
                                <label for="role-permission-{{ $permission['name'] }}" class="cursor-pointer text-sm font-normal">{{ $permission['name'] }}</label>
                            </div>
                        @endforeach
                    </div>
                    @error('permissions')
                        <p role="alert" class="text-xs text-destructive">{{ $message }}</p>
                    @enderror
                    @error('permissions.*')
                        <p role="alert" class="text-xs text-destructive">{{ $message }}</p>
                    @enderror
                </fieldset>
            </div>
            <footer class="justify-end gap-2 border-t bg-transparent px-4 py-3 md:px-5">
                <a href="{{ route('settings.roles.index') }}" class="btn" data-variant="outline">Batal</a>
                <button type="submit" class="btn" wire:loading.attr="disabled" wire:target="save">Tambah peran</button>
            </footer>
        </section>
    </form>
</div>
