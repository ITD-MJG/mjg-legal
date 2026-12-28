<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="space-y-1">
            <div class="text-xs text-muted-foreground">
                <a href="{{ route('settings.users.index') }}" class="underline-offset-2 hover:underline">Pengguna</a>
                <span> / {{ $user->nama_lengkap }}</span>
            </div>
            <h1 class="text-2xl font-semibold tracking-tight">{{ $user->nama_lengkap }}</h1>
            <p class="text-sm text-muted-foreground">
                Kode: {{ $user->kode_singkatan }} &middot; {{ $permissions->count() }} hak akses melalui peran yang diberikan
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('settings.users.index') }}" class="btn" data-variant="outline">Kembali ke Pengguna</a>
            @can('edit-users')
                <a href="{{ route('settings.users.edit', ['user' => $user->uuid]) }}" class="btn">Ubah pengguna</a>
            @endcan
        </div>
    </div>

    <section class="card gap-0 overflow-hidden py-0">
        <header class="border-b px-4 py-3 md:px-5">
            <h2 class="text-sm font-semibold">Detail pengguna</h2>
            <p class="text-xs text-muted-foreground">Profil akun dan konfigurasi akses.</p>
        </header>
        <div class="p-0">
            <dl class="grid gap-px bg-border sm:grid-cols-2 lg:grid-cols-3">
                <div class="bg-background p-4">
                    <dt class="text-xs font-medium text-muted-foreground">Nama lengkap</dt>
                    <dd class="mt-1 text-sm">{{ $user->nama_lengkap }}</dd>
                </div>
                <div class="bg-background p-4">
                    <dt class="text-xs font-medium text-muted-foreground">Kode inisial</dt>
                    <dd class="mt-1 text-sm">{{ $user->kode_singkatan }}</dd>
                </div>
                <div class="bg-background p-4">
                    <dt class="text-xs font-medium text-muted-foreground">Email</dt>
                    <dd class="mt-1 text-sm">{{ $user->email ?: '—' }}</dd>
                </div>
                <div class="bg-background p-4">
                    <dt class="text-xs font-medium text-muted-foreground">Departemen bawaan</dt>
                    <dd class="mt-1 text-sm">{{ $user->departemen_default ?: '—' }}</dd>
                </div>
                <div class="bg-background p-4">
                    <dt class="text-xs font-medium text-muted-foreground">Status</dt>
                    <dd class="mt-1">
                        <span class="badge" data-variant="{{ $user->status === 'approved' ? 'secondary' : ($user->status === 'pending' ? 'outline' : 'destructive') }}">{{ \App\Enums\AccountStatus::tryFrom($user->status)?->label() ?? $user->status }}</span>
                    </dd>
                </div>
            </dl>
        </div>
    </section>

    <section class="card gap-0 overflow-hidden py-0">
        <header class="border-b px-4 py-3 md:px-5">
            <h2 class="text-sm font-semibold">Peran yang diberikan</h2>
            <p class="text-xs text-muted-foreground">Peran Spatie yang terpasang pada akun ini.</p>
        </header>
        <div class="flex flex-wrap gap-1.5 p-4 md:p-5">
            @forelse ($user->roles as $role)
                <a href="{{ route('settings.roles.show', ['role' => $role->id]) }}" class="badge" data-variant="secondary">{{ $role->name }}</a>
            @empty
                <span class="text-sm text-muted-foreground">Belum ada peran.</span>
            @endforelse
        </div>
    </section>

    <section class="card gap-0 overflow-hidden py-0">
        <header class="border-b px-4 py-3 md:px-5">
            <h2 class="text-sm font-semibold">Hak akses efektif</h2>
            <p class="text-xs text-muted-foreground">{{ $permissions->count() }} hak akses diberikan melalui peran.</p>
        </header>
        <div class="flex flex-wrap gap-1.5 p-4 md:p-5">
            @forelse ($permissions as $permission)
                <a href="{{ route('settings.permissions.show', ['permission' => $permission->id]) }}" class="badge" data-variant="outline">{{ $permission->name }}</a>
            @empty
                <span class="text-sm text-muted-foreground">Belum ada hak akses.</span>
            @endforelse
        </div>
    </section>
</div>
