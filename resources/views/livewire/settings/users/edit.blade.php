<div class="space-y-5">
    <div class="space-y-1">
        <div class="text-xs text-muted-foreground">
            <a href="{{ route('settings.users.index') }}" class="underline-offset-2 hover:underline">Users</a>
            <span> / </span>
            <a href="{{ route('settings.users.show', ['user' => $user->uuid]) }}" class="underline-offset-2 hover:underline">{{ $user->nama_lengkap }}</a>
            <span> / Edit</span>
        </div>
        <h1 class="text-2xl font-semibold tracking-tight">Edit User</h1>
        <p class="text-sm text-muted-foreground">Update user details, status, and role assignment.</p>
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
                        <input id="user-code" type="text" value="{{ $user->kode_singkatan }}" class="input w-full" disabled>
                        <p class="text-xs text-muted-foreground">Initial code cannot be changed.</p>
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
                        <label for="user-password">New Password</label>
                        <input id="user-password" type="password" wire:model="password" class="input w-full" placeholder="Leave blank to keep current password">
                        @error('password')
                            <p role="alert" class="text-xs text-destructive">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="space-y-1" role="group">
                        <label for="user-password-confirm">Confirm New Password</label>
                        <input id="user-password-confirm" type="password" wire:model="password_confirm" class="input w-full">
                        @error('password_confirm')
                            <p role="alert" class="text-xs text-destructive">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-1" role="group">
                        <label for="user-role">Role</label>
                        <select id="user-role" wire:model="role" class="select w-full" required>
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
                <a href="{{ route('settings.users.show', ['user' => $user->uuid]) }}" class="btn" data-variant="outline">Cancel</a>
                <button type="submit" class="btn" wire:loading.attr="disabled" wire:target="save">Save Changes</button>
            </footer>
        </section>
    </form>
</div>
