<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="space-y-1">
            <h1 class="text-2xl font-semibold tracking-tight">Hak Akses</h1>
        </div>
        <a href="{{ route('settings.permissions.create') }}" class="btn">+ Tambah hak akses</a>
    </div>

    <section class="card gap-0 overflow-hidden py-0">
        <header class="flex flex-wrap items-center justify-between gap-3 border-b px-4 py-3 md:px-5">
            <form class="flex w-full flex-wrap items-center gap-2 sm:w-auto" role="search" wire:submit="applyFilters">
                <div class="relative w-full sm:w-72">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground">
                        <circle cx="11" cy="11" r="8" />
                        <path d="m21 21-4.3-4.3" />
                    </svg>
                    <input
                        id="permission-search"
                        type="search"
                        name="q"
                        wire:model="q"
                        class="input w-full pl-8"
                        placeholder="Cari hak akses atau peran..."
                        aria-label="Cari hak akses"
                    >
                </div>
                <button type="submit" class="btn" data-size="sm">Cari</button>
                @if ($filters['q'] !== '')
                    <button type="button" class="btn" data-variant="outline" data-size="sm" wire:click="resetFilters">Atur ulang</button>
                @endif
            </form>
        </header>

        <div class="overflow-x-auto rounded-b-xl px-0">
            <div class="table-container">
                <table class="table w-full min-w-[760px] text-sm">
                    <thead class="bg-muted/40 text-xs text-muted-foreground">
                        <tr class="border-b text-left hover:bg-transparent">
                            <th class="w-[240px] p-3 font-medium">Hak Akses</th>
                            <th class="p-3 font-medium">Peran</th>
                            <th class="w-[210px] p-3 font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($permissions as $permission)
                            <tr wire:key="permission-{{ $permission['id'] }}" data-href="{{ route('settings.permissions.show', ['permission' => $permission['id']]) }}" class="cursor-pointer border-b transition-colors last:border-0 hover:bg-muted/30">
                                <td class="whitespace-normal p-3">
                                    <a href="{{ route('settings.permissions.show', ['permission' => $permission['id']]) }}" class="font-medium underline-offset-2 hover:underline">{{ $permission['name'] }}</a>
                                </td>
                                <td class="whitespace-normal p-3">
                                    <div class="flex flex-wrap gap-1">
                                        @forelse ($permission['roles'] as $role)
                                            <span>{{ $role['name'] }}{{ $loop->last ? '' : ',' }}</span>
                                        @empty
                                            <span class="text-xs text-muted-foreground">Belum ada peran</span>
                                        @endforelse
                                    </div>
                                </td>
                                <td class="cursor-default whitespace-nowrap p-3" data-no-row-click>
                                    <div class="flex items-center gap-1">
                                        <a href="{{ route('settings.permissions.show', ['permission' => $permission['id']]) }}" class="btn" data-variant="outline" data-size="sm">Lihat</a>
                                        <a href="{{ route('settings.permissions.edit', ['permission' => $permission['id']]) }}" class="btn" data-variant="outline" data-size="sm">Ubah</a>
                                        <button
                                            type="button"
                                            class="btn"
                                            data-variant="destructive"
                                            data-size="sm"
                                            x-on:click="$dispatch('confirm-delete', { message: @js('Hapus hak akses '.$permission['name'].'? Tindakan ini tidak dapat dibatalkan.'), action: () => $wire.delete({{ $permission['id'] }}) })"
                                            @disabled($permission['roles_count'] > 0)
                                            @if ($permission['roles_count'] > 0) title="Hak akses masih dipakai peran" @endif
                                        >Hapus</button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="whitespace-normal p-8 text-center text-muted-foreground">Hak akses tidak ditemukan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</div>
