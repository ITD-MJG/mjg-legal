<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="space-y-1">
            <h1 class="text-2xl font-semibold tracking-tight">Peran</h1>
        </div>
        <a href="{{ route('settings.roles.create') }}" class="btn">+ Tambah peran</a>
    </div>

    <section
        class="card gap-0 overflow-visible py-0"
        x-data="{ cols: { permissions: true, users: true, ...JSON.parse(localStorage.getItem('roles.columns') || '{}') } }"
        x-init="$watch('cols', (value) => localStorage.setItem('roles.columns', JSON.stringify(value)))"
    >
        <header class="flex flex-wrap items-center justify-between gap-3 border-b px-4 py-3 md:px-5">
            <form class="relative w-full sm:w-64 md:w-80" role="search" wire:submit="applyFilters">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground">
                    <circle cx="11" cy="11" r="8" />
                    <path d="m21 21-4.3-4.3" />
                </svg>
                <input
                    id="role-search"
                    type="search"
                    name="q"
                    wire:model="q"
                    class="input w-full pl-8"
                    placeholder="Cari peran atau hak akses..."
                    aria-label="Cari peran"
                >
            </form>

            <div class="ml-auto flex flex-wrap items-center gap-2">
                <x-bulk-delete-button :count="count($selected)" noun="peran" />
                <x-column-toggle name="roles" :columns="['permissions' => ['Hak Akses', 'flex'], 'users' => ['Pengguna', 'flex']]" />
            </div>
        </header>

        <div class="overflow-x-auto px-0">
            <div class="table-container">
                <table class="table w-full text-sm">
                    <thead class="bg-muted/40 text-xs text-muted-foreground">
                        <tr class="border-b text-left hover:bg-transparent">
                            <th class="w-10 px-2 py-3 font-medium"><x-select-all :ids="$selectableIds" :selected="$selected" /></th>
                            <x-sortable-th label="Peran" column="name" :sort-column="$sort" :sort-dir="$dir" class="px-2 py-3 font-medium" />
                            <x-sortable-th label="Hak Akses" column="permissions_count" :sort-column="$sort" :sort-dir="$dir" class="hidden w-[120px] px-2 py-3 font-medium sm:table-cell" x-show="cols.permissions !== false" />
                            <x-sortable-th label="Pengguna" column="users_count" :sort-column="$sort" :sort-dir="$dir" class="hidden w-[120px] px-2 py-3 font-medium sm:table-cell" x-show="cols.users !== false" />
                            <th class="sticky right-0 z-10 w-px border-l bg-muted px-2 py-3 font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($roles as $role)
                            <tr wire:key="role-{{ $role['id'] }}" data-href="{{ route('settings.roles.show', ['role' => $role['id']]) }}" class="cursor-pointer border-b align-top transition-colors last:border-0 hover:bg-muted/30">
                                <td class="w-10 cursor-default px-2 py-3 align-top" data-no-row-click>
                                    <input
                                        type="checkbox"
                                        aria-label="Pilih {{ $role['name'] }}"
                                        wire:model.live="selected"
                                        value="{{ $role['id'] }}"
                                        @checked(in_array((string) $role['id'], $selected, true))
                                        @disabled(! in_array($role['id'], $selectableIds, true))
                                    >
                                </td>
                                <td class="whitespace-normal px-2 py-3 align-top">
                                    <a href="{{ route('settings.roles.show', ['role' => $role['id']]) }}" class="font-medium underline-offset-2 hover:underline">{{ $role['name'] }}</a>
                                    @if ($role['is_protected'])
                                        <div class="mt-1"><span class="text-xs text-muted-foreground">Bawaan</span></div>
                                    @endif
                                </td>
                                <td class="hidden whitespace-nowrap px-2 py-3 align-top tabular-nums sm:table-cell" x-show="cols.permissions !== false">{{ $role['permissions_count'] }}</td>
                                <td class="hidden whitespace-nowrap px-2 py-3 align-top tabular-nums sm:table-cell" x-show="cols.users !== false">{{ $role['users_count'] }}</td>
                                <td class="sticky right-0 z-10 cursor-default border-l bg-card px-2 py-3 align-top whitespace-nowrap" data-no-row-click>
                                    <div class="grid w-max grid-cols-2 gap-1 sm:flex">
                                        <a href="{{ route('settings.roles.show', ['role' => $role['id']]) }}" class="btn max-2xl:px-2" data-variant="outline" data-size="sm" title="Lihat"><x-heroicon name="eye" class="size-4 2xl:hidden" /><span class="sr-only 2xl:not-sr-only">Lihat</span></a>
                                        <a href="{{ route('settings.roles.edit', ['role' => $role['id']]) }}" class="btn max-2xl:px-2" data-variant="primary" data-size="sm" title="Ubah"><x-heroicon name="pencil-square" class="size-4 2xl:hidden" /><span class="sr-only 2xl:not-sr-only">Ubah</span></a>
                                        <button
                                            type="button"
                                            class="btn max-2xl:px-2"
                                            data-variant="destructive"
                                            data-size="sm"
                                            x-on:click="$dispatch('confirm-delete', { message: @js('Hapus peran '.$role['name'].'? Tindakan ini tidak dapat dibatalkan.'), action: () => $wire.delete({{ $role['id'] }}) })"
                                            @disabled($role['is_protected'])
                                            title="{{ $role['is_protected'] ? 'Peran bawaan tidak dapat dihapus' : 'Hapus' }}"
                                        ><x-heroicon name="trash" class="size-4 2xl:hidden" /><span class="sr-only 2xl:not-sr-only">Hapus</span></button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="whitespace-normal p-8 text-center text-muted-foreground">Peran tidak ditemukan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="px-4 pb-3">
            <x-table-pagination :paginator="$paginator" :per-page="$perPage" />
        </div>
    </section>
</div>
