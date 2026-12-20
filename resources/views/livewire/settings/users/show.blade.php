<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="space-y-1">
            <div class="text-xs text-muted-foreground">
                <a href="{{ route('settings.users.index') }}" class="underline-offset-2 hover:underline">Users</a>
                <span> / {{ $user->nama_lengkap }}</span>
            </div>
            <h1 class="text-2xl font-semibold tracking-tight">{{ $user->nama_lengkap }}</h1>
            <p class="text-sm text-muted-foreground">
                Code: {{ $user->kode_singkatan }} &middot; {{ $permissions->count() }} permission(s) through assigned roles
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('settings.users.index') }}" class="btn" data-variant="outline">Back to Users</a>
            <a href="{{ route('settings.users.edit', ['user' => $user->uuid]) }}" class="btn">Edit User</a>
        </div>
    </div>

    <section class="card gap-0 overflow-hidden py-0">
        <header class="border-b px-4 py-3 md:px-5">
            <h2 class="text-sm font-semibold">User Details</h2>
            <p class="text-xs text-muted-foreground">Account profile and access configuration.</p>
        </header>
        <div class="p-0">
            <dl class="grid gap-px bg-border sm:grid-cols-2 lg:grid-cols-3">
                <div class="bg-background p-4">
                    <dt class="text-xs font-medium text-muted-foreground">Full Name</dt>
                    <dd class="mt-1 text-sm">{{ $user->nama_lengkap }}</dd>
                </div>
                <div class="bg-background p-4">
                    <dt class="text-xs font-medium text-muted-foreground">Initial Code</dt>
                    <dd class="mt-1 text-sm">{{ $user->kode_singkatan }}</dd>
                </div>
                <div class="bg-background p-4">
                    <dt class="text-xs font-medium text-muted-foreground">Email</dt>
                    <dd class="mt-1 text-sm">{{ $user->email ?: '—' }}</dd>
                </div>
                <div class="bg-background p-4">
                    <dt class="text-xs font-medium text-muted-foreground">Default Department</dt>
                    <dd class="mt-1 text-sm">{{ $user->departemen_default ?: '—' }}</dd>
                </div>
                <div class="bg-background p-4">
                    <dt class="text-xs font-medium text-muted-foreground">Allowed Departments</dt>
                    <dd class="mt-1 text-sm">{{ $user->allowed_departments ?: '—' }}</dd>
                </div>
                <div class="bg-background p-4">
                    <dt class="text-xs font-medium text-muted-foreground">Status</dt>
                    <dd class="mt-1">
                        <span class="badge" data-variant="{{ $user->status === 'approved' ? 'secondary' : ($user->status === 'pending' ? 'outline' : 'destructive') }}">{{ $user->status }}</span>
                    </dd>
                </div>
            </dl>
        </div>
    </section>

    <section class="card gap-0 overflow-hidden py-0">
        <header class="border-b px-4 py-3 md:px-5">
            <h2 class="text-sm font-semibold">Assigned Roles</h2>
            <p class="text-xs text-muted-foreground">Spatie roles attached to this account.</p>
        </header>
        <div class="flex flex-wrap gap-1.5 p-4 md:p-5">
            @forelse ($user->roles as $role)
                <a href="{{ route('settings.roles.show', ['role' => $role->id]) }}" class="badge" data-variant="secondary">{{ $role->name }}</a>
            @empty
                <span class="text-sm text-muted-foreground">No roles assigned.</span>
            @endforelse
        </div>
    </section>

    <section class="card gap-0 overflow-hidden py-0">
        <header class="border-b px-4 py-3 md:px-5">
            <h2 class="text-sm font-semibold">Effective Permissions</h2>
            <p class="text-xs text-muted-foreground">{{ $permissions->count() }} permission(s) granted through assigned roles.</p>
        </header>
        <div class="flex flex-wrap gap-1.5 p-4 md:p-5">
            @forelse ($permissions as $permission)
                <a href="{{ route('settings.permissions.show', ['permission' => $permission->id]) }}" class="badge" data-variant="outline">{{ $permission->name }}</a>
            @empty
                <span class="text-sm text-muted-foreground">No permissions granted.</span>
            @endforelse
        </div>
    </section>
</div>
