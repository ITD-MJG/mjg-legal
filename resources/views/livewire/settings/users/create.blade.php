<div class="space-y-5">
    <div class="space-y-1">
        <div class="text-xs text-muted-foreground">
            <a href="{{ route('settings.users.index') }}" class="underline-offset-2 hover:underline">Pengguna</a>
            <span> / Tambah</span>
        </div>
        <h1 class="text-2xl font-semibold tracking-tight">Tambah pengguna</h1>
    </div>

    <form wire:submit="save" class="max-w-2xl">
        <section class="card overflow-hidden py-0">
            <section class="space-y-5 p-4 md:p-5">
                <div class="space-y-1" role="group">
                    <label for="user-name">Nama lengkap</label>
                    <input id="user-name" type="text" wire:model="nama_lengkap" class="input w-full" required>
                    @error('nama_lengkap')
                        <p role="alert" class="text-xs text-destructive">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-1" role="group">
                        <label for="user-code">Kode inisial</label>
                        <input id="user-code" type="text" wire:model="kode_singkatan" class="input w-full" maxlength="10" required>
                        @error('kode_singkatan')
                            <p role="alert" class="text-xs text-destructive">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="space-y-1" role="group">
                        <label for="user-email">Email</label>
                        <input id="user-email" type="email" wire:model="email" class="input w-full">
                        @error('email')
                            <p role="alert" class="text-xs text-destructive">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-1" role="group">
                        <label for="user-role">Peran</label>
                        <select id="user-role" wire:model="role" class="select w-full" required>
                            <option value="" disabled>Pilih peran</option>
                            @foreach ($roles as $roleOption)
                                <option value="{{ $roleOption['name'] }}">{{ $roleOption['name'] }}</option>
                            @endforeach
                        </select>
                        @error('role')
                            <p role="alert" class="text-xs text-destructive">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="space-y-1" role="group">
                        <label for="user-default-dept">Departemen bawaan</label>
                        <input id="user-default-dept" type="text" wire:model="departemen_default" class="input w-full" placeholder="ALL" required>
                        @error('departemen_default')
                            <p role="alert" class="text-xs text-destructive">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <p class="text-xs text-muted-foreground">Kata sandi bawaan: <span class="font-medium">{{ \App\Models\User::DEFAULT_PASSWORD }}</span></p>
            </section>
            <footer class="justify-end gap-2 border-t bg-transparent px-4 py-3 md:px-5">
                <a href="{{ route('settings.users.index') }}" class="btn" data-variant="outline">Batal</a>
                <button type="submit" class="btn" wire:loading.attr="disabled" wire:target="save">Tambah pengguna</button>
            </footer>
        </section>
    </form>
</div>
