<div class="space-y-5">
    <div class="space-y-1">
        <div class="text-xs text-muted-foreground">
            <a href="{{ route('settings.users.index') }}" class="underline-offset-2 hover:underline">Users</a>
            <span> / Create</span>
        </div>
        <h1 class="text-2xl font-semibold tracking-tight">Create User</h1>
        <p class="text-sm text-muted-foreground">Add a user account and assign a role.</p>
    </div>

    <form wire:submit="save" class="max-w-2xl">
        <section class="card gap-0 overflow-hidden py-0">
            <header class="border-b px-4 py-3 md:px-5">
                <h2 class="text-sm font-semibold">User Details</h2>
            </header>
            <section class="space-y-5 p-4 md:p-5">
                <div class="space-y-1" role="group">
                    <label for="user-name">Full Name</label>
                    <input id="user-name" type="text" wire:model="nama_lengkap" class="input w-full" required>
                    @error('nama_lengkap')
                        <p role="alert" class="text-xs text-destructive">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-1" role="group">
                        <label for="user-code">Initial Code</label>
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
                        <label for="user-password">Password</label>
                        <input id="user-password" type="password" wire:model="password" class="input w-full" required>
                        @error('password')
                            <p role="alert" class="text-xs text-destructive">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="space-y-1" role="group">
                        <label for="user-password-confirm">Confirm Password</label>
                        <input id="user-password-confirm" type="password" wire:model="password_confirm" class="input w-full" required>
                        @error('password_confirm')
                            <p role="alert" class="text-xs text-destructive">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-1" role="group">
                        <label for="user-role">Role</label>
                        <select id="user-role" wire:model="role" class="select w-full" required>
                            <option value="" disabled>Select a role</option>
                            @foreach ($roles as $roleOption)
                                <option value="{{ $roleOption['name'] }}">{{ $roleOption['name'] }}</option>
                            @endforeach
                        </select>
                        @error('role')
                            <p role="alert" class="text-xs text-destructive">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="space-y-1" role="group">
                        <label for="user-status">Status</label>
                        <select id="user-status" wire:model="status" class="select w-full" required>
                            @foreach ($statuses as $statusOption)
                                <option value="{{ $statusOption }}">{{ $statusOption }}</option>
                            @endforeach
                        </select>
                        @error('status')
                            <p role="alert" class="text-xs text-destructive">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-1" role="group">
                        <label for="user-default-dept">Default Department</label>
                        <input id="user-default-dept" type="text" wire:model="departemen_default" class="input w-full" placeholder="ALL" required>
                        @error('departemen_default')
                            <p role="alert" class="text-xs text-destructive">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="space-y-1" role="group">
                        <label for="user-allowed-depts">Allowed Departments</label>
                        <input id="user-allowed-depts" type="text" wire:model="allowed_departments" class="input w-full" placeholder="Optional, comma-separated codes">
                        @error('allowed_departments')
                            <p role="alert" class="text-xs text-destructive">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </section>
            <footer class="justify-end gap-2 border-t bg-transparent px-4 py-3 md:px-5">
                <a href="{{ route('settings.users.index') }}" class="btn" data-variant="outline">Cancel</a>
                <button type="submit" class="btn" wire:loading.attr="disabled" wire:target="save">Create User</button>
            </footer>
        </section>
    </form>
</div>
