<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="space-y-1">
            <div class="text-xs text-muted-foreground">
                <a href="{{ route('settings.permissions.index') }}" class="underline-offset-2 hover:underline">Hak Akses</a>
                <span> / {{ $permission['name'] }}</span>
            </div>
            <h1 class="text-2xl font-semibold tracking-tight">{{ $permission['name'] }}</h1>
            <p class="text-sm text-muted-foreground">
                Guard: {{ $permission['guard_name'] }} &middot; {{ $permission['roles_count'] }} peran
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('settings.permissions.index') }}" class="btn" data-variant="outline">Kembali ke Hak Akses</a>
            <a href="{{ route('settings.permissions.edit', ['permission' => $permission['id']]) }}" class="btn">Ubah hak akses</a>
        </div>
    </div>

    <section class="card gap-0 overflow-hidden py-0">
        <header class="border-b px-4 py-3 md:px-5">
            <h2 class="text-sm font-semibold">Peran dengan hak akses ini</h2>
            <p class="text-xs text-muted-foreground">Peran yang saat ini memberikan hak akses ini.</p>
        </header>
        <div class="flex flex-wrap gap-1.5 p-4 md:p-5">
            @forelse ($permission['roles'] as $role)
                <a href="{{ route('settings.roles.show', ['role' => $role['id']]) }}" class="badge" data-variant="secondary">{{ $role['name'] }}</a>
            @empty
                <span class="text-sm text-muted-foreground">Belum ada peran.</span>
            @endforelse
        </div>
    </section>

    <section class="card gap-0 overflow-hidden py-0">
        <header class="border-b px-4 py-3 md:px-5">
            <h2 class="text-sm font-semibold">Pengguna dengan hak akses ini</h2>
            <p class="text-xs text-muted-foreground">{{ count($permission['users'] ?? []) }} pengguna melalui peran yang diberikan.</p>
        </header>
        <div class="overflow-x-auto rounded-b-xl px-0">
            <div class="table-container">
                <table class="table w-full min-w-[560px] text-sm">
                    <thead class="bg-muted/40 text-xs text-muted-foreground">
                        <tr class="border-b text-left hover:bg-transparent">
                            <th class="p-3 font-medium">Nama</th>
                            <th class="p-3 font-medium">Kode</th>
                            <th class="p-3 font-medium">Email</th>
                            <th class="p-3 font-medium">Peran</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($permission['users'] ?? [] as $assignedUser)
                            <tr wire:key="permission-user-{{ $assignedUser['id'] }}" class="border-b transition-colors last:border-0 hover:bg-muted/30">
                                <td class="whitespace-normal p-3">
                                    <a href="{{ route('settings.users.show', ['user' => $assignedUser['uuid']]) }}" class="underline-offset-2 hover:underline">{{ $assignedUser['nama_lengkap'] }}</a>
                                </td>
                                <td class="whitespace-nowrap p-3">{{ $assignedUser['kode_singkatan'] }}</td>
                                <td class="whitespace-normal p-3">{{ $assignedUser['email'] ?: '—' }}</td>
                                <td class="whitespace-normal p-3">
                                    <span class="badge" data-variant="outline">{{ $assignedUser['role'] }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="whitespace-normal p-8 text-center text-muted-foreground">Belum ada pengguna dengan hak akses ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</div>
