<div class="space-y-5">
    <div class="space-y-1">
        <div class="text-xs text-muted-foreground">
            <a href="{{ route('settings.permissions.index') }}" class="underline-offset-2 hover:underline">Permissions</a>
            <span> / Create</span>
        </div>
        <h1 class="text-2xl font-semibold tracking-tight">Create Permission</h1>
        <p class="text-sm text-muted-foreground">Define a permission and choose which roles receive it.</p>
    </div>

    <form wire:submit="save" class="max-w-2xl">
        <section class="card gap-0 overflow-hidden py-0">
            <header class="border-b px-4 py-3 md:px-5">
                <h2 class="text-sm font-semibold">Permission Details</h2>
            </header>
            <div class="space-y-5 p-4 md:p-5">
                <div class="space-y-1" role="group">
                    <label for="permission-name">Permission Name</label>
                    <input id="permission-name" type="text" wire:model="name" class="input w-full" required>
                    @error('name')
                        <p role="alert" class="text-xs text-destructive">{{ $message }}</p>
                    @enderror
                </div>

                <fieldset class="space-y-2">
                    <legend class="text-sm leading-none font-medium">Roles</legend>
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
                <a href="{{ route('settings.permissions.index') }}" class="btn" data-variant="outline">Cancel</a>
                <button type="submit" class="btn" wire:loading.attr="disabled" wire:target="save">Create Permission</button>
            </footer>
        </section>
    </form>
</div>
