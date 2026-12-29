@php
    $currentUserId = auth()->id();
@endphp

<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="space-y-1">
            <h1 class="text-2xl font-semibold tracking-tight">Pengguna</h1>
        </div>
        @can('create-users')
            <button type="button" class="btn" onclick="document.getElementById('create-user-dialog').showModal()">+ Tambah pengguna</button>
        @endcan
    </div>

    <section
        class="card gap-0 overflow-visible py-0"
        x-data="{ cols: { initial: true, email: true, department: true, roles: true, status: true, ...JSON.parse(localStorage.getItem('users.columns') || '{}') } }"
        x-init="$watch('cols', (value) => localStorage.setItem('users.columns', JSON.stringify(value)))"
    >
        <header class="flex flex-wrap items-center justify-between gap-3 border-b px-4 py-3 md:px-5">
            <form class="relative w-full sm:w-64 md:w-80" role="search" wire:submit="applyFilters">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground">
                    <circle cx="11" cy="11" r="8" />
                    <path d="m21 21-4.3-4.3" />
                </svg>
                <input
                    id="user-search"
                    type="search"
                    name="q"
                    wire:model="q"
                    class="input w-full pl-8"
                    placeholder="Cari pengguna..."
                    aria-label="Cari pengguna"
                >
            </form>

            <div class="ml-auto flex flex-wrap items-center gap-2">
                <x-filter-popover name="users" :count="(int) ($filters['role'] !== '') + (int) ($filters['status'] !== '')" class="w-72">
                    <div class="space-y-1">
                        <label for="filter-role" class="field-label text-xs">Peran</label>
                        <select id="filter-role" wire:model="role" name="role" class="select w-full">
                            <option value="">Semua peran</option>
                            @foreach ($roles as $roleOption)
                                <option value="{{ $roleOption['name'] }}">{{ $roleOption['name'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="space-y-1">
                        <label for="filter-status" class="field-label text-xs">Status</label>
                        <select id="filter-status" wire:model="status" name="status" class="select w-full">
                            <option value="">Semua status</option>
                            @foreach ($statuses as $statusOption)
                                <option value="{{ $statusOption }}">{{ \App\Enums\AccountStatus::tryFrom($statusOption)?->label() ?? $statusOption }}</option>
                            @endforeach
                        </select>
                    </div>
                </x-filter-popover>
                <x-column-toggle name="users" :columns="['initial' => ['Inisial', 'hidden md:flex'], 'email' => ['Email', 'hidden md:flex'], 'department' => ['Dept', 'hidden md:flex'], 'roles' => ['Peran', 'flex'], 'status' => ['Status', 'hidden md:flex']]" />
            </div>
        </header>

        @if (count($selected))
            <div class="flex flex-wrap items-center gap-2 border-b px-2 py-2">
                @can('edit-users')
                    <select wire:model.live="bulkRole" class="select" data-size="sm" aria-label="Pilih peran untuk pengguna terpilih">
                        <option value="">Pilih peran...</option>
                        @foreach ($roles as $roleOption)
                            <option value="{{ $roleOption['name'] }}">{{ $roleOption['name'] }}</option>
                        @endforeach
                    </select>
                    <button type="button" class="btn" data-size="sm" wire:click="bulkAssignRole" @disabled($bulkRole === '')>Terapkan peran</button>
                @endcan
                @can('delete-users')
                    <x-bulk-delete-button :count="count($selected)" noun="pengguna" />
                @endcan
            </div>
        @endif

        <div class="overflow-x-auto px-0">
            <div class="table-container">
                <table class="table w-full text-sm">
                    <thead class="bg-muted/40 text-xs text-muted-foreground">
                        <tr class="border-b text-left hover:bg-transparent">
                            <th class="w-10 px-2 py-3 font-medium"><x-select-all :ids="$selectableIds" :selected="$selected" /></th>
                            <x-sortable-th label="Nama" column="name" :sort-column="$sort" :sort-dir="$dir" class="px-2 py-3 font-medium" />
                            <x-sortable-th label="Inisial" column="initial" :sort-column="$sort" :sort-dir="$dir" class="hidden px-2 py-3 font-medium md:table-cell" x-show="cols.initial !== false" />
                            <x-sortable-th label="Email" column="email" :sort-column="$sort" :sort-dir="$dir" class="hidden px-2 py-3 font-medium md:table-cell" x-show="cols.email !== false" />
                            <x-sortable-th label="Dept" column="department" :sort-column="$sort" :sort-dir="$dir" class="hidden px-2 py-3 font-medium md:table-cell" x-show="cols.department !== false" />
                            <x-sortable-th label="Peran" column="roles" :sort-column="$sort" :sort-dir="$dir" class="hidden px-2 py-3 font-medium sm:table-cell" x-show="cols.roles !== false" />
                            <x-sortable-th label="Status" column="status" :sort-column="$sort" :sort-dir="$dir" class="hidden px-2 py-3 font-medium md:table-cell" x-show="cols.status !== false" />
                            <th class="sticky right-0 z-10 w-px border-l bg-muted px-2 py-3 font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($users as $user)
                            <tr wire:key="user-{{ $user['uuid'] }}" data-href="{{ route('settings.users.show', ['user' => $user['uuid']]) }}" class="cursor-pointer border-b align-top transition-colors last:border-0 hover:bg-muted/30">
                                <td class="w-10 cursor-default px-2 py-3 align-top" data-no-row-click>
                                    <input
                                        type="checkbox"
                                        aria-label="Pilih {{ $user['nama_lengkap'] }}"
                                        wire:model.live="selected"
                                        value="{{ $user['uuid'] }}"
                                        @checked(in_array((string) $user['uuid'], $selected, true))
                                        @disabled($user['id'] === $currentUserId)
                                    >
                                </td>
                                <td class="whitespace-normal px-2 py-3 align-top">
                                    <div class="flex items-center gap-1">
                                        <a href="{{ route('settings.users.show', ['user' => $user['uuid']]) }}" class="font-medium underline-offset-2 hover:underline">{{ $user['nama_lengkap'] }}</a>
                                        <x-copy-button :value="$user['nama_lengkap']" label="nama" class="-my-0.5" />
                                    </div>
                                    <div class="mt-0.5 text-xs text-muted-foreground max-sm:wrap-anywhere md:hidden">
                                        <div class="flex items-center gap-1">{{ $user['kode_singkatan'] }} <x-copy-button :value="$user['kode_singkatan']" label="inisial" /></div>
                                        @if ($user['email'])
                                            <div class="flex items-center gap-1"><span class="min-w-0">{{ $user['email'] }}</span> <x-copy-button :value="$user['email']" label="email" /></div>
                                        @endif
                                    </div>
                                </td>
                                <td class="hidden whitespace-nowrap px-2 py-3 align-top md:table-cell" x-show="cols.initial !== false">{{ $user['kode_singkatan'] }} <x-copy-button :value="$user['kode_singkatan']" label="inisial" class="-my-0.5" /></td>
                                <td class="hidden whitespace-normal px-2 py-3 align-top wrap-anywhere md:table-cell" x-show="cols.email !== false">
                                    @if ($user['email'])
                                        {{ $user['email'] }} <x-copy-button :value="$user['email']" label="email" class="-my-0.5" />
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="hidden whitespace-normal px-2 py-3 align-top md:table-cell" x-show="cols.department !== false">{{ $user['departemen_default'] ?: '—' }}</td>
                                <td class="hidden whitespace-normal px-2 py-3 align-top sm:table-cell" x-show="cols.roles !== false">
                                    <div class="flex flex-wrap gap-1">
                                        @forelse ($user['roles'] as $userRole)
                                            <a href="{{ route('settings.roles.show', ['role' => $userRole['id']]) }}" class="underline-offset-2 hover:underline">{{ $userRole['name'] }}</a>
                                        @empty
                                            <span class="text-xs text-muted-foreground">Belum ada peran</span>
                                        @endforelse
                                    </div>
                                </td>
                                <td class="hidden whitespace-nowrap px-2 py-3 align-top md:table-cell" x-show="cols.status !== false">
                                    @if ($user['status'] === 'approved')
                                        {{ \App\Enums\AccountStatus::tryFrom($user['status'])?->label() ?? $user['status'] }}
                                    @else
                                        <span class="badge" data-variant="{{ $user['status'] === 'pending' ? 'outline' : 'destructive' }}">{{ \App\Enums\AccountStatus::tryFrom($user['status'])?->label() ?? $user['status'] }}</span>
                                    @endif
                                </td>
                                <td class="sticky right-0 z-10 cursor-default border-l bg-card px-2 py-3 align-top whitespace-nowrap" data-no-row-click>
                                    <div class="grid w-max grid-cols-2 gap-1 sm:flex">
                                        <a href="{{ route('settings.users.show', ['user' => $user['uuid']]) }}" class="btn max-2xl:px-2" data-variant="outline" data-size="sm" title="Lihat"><x-heroicon name="eye" class="size-4 2xl:hidden" /><span class="sr-only 2xl:not-sr-only">Lihat</span></a>
                                        @can('edit-users')
                                            <a href="{{ route('settings.users.edit', ['user' => $user['uuid']]) }}" class="btn max-2xl:px-2" data-variant="primary" data-size="sm" title="Ubah"><x-heroicon name="pencil-square" class="size-4 2xl:hidden" /><span class="sr-only 2xl:not-sr-only">Ubah</span></a>
                                        @endcan
                                        @can('delete-users')
                                            <button
                                                type="button"
                                                class="btn max-2xl:px-2"
                                                data-variant="destructive"
                                                data-size="sm"
                                                x-on:click="$dispatch('confirm-delete', { message: @js('Hapus pengguna '.$user['nama_lengkap'].'? Tindakan ini tidak dapat dibatalkan.'), action: () => $wire.delete('{{ $user['uuid'] }}') })"
                                                @disabled($user['id'] === $currentUserId)
                                                title="{{ $user['id'] === $currentUserId ? 'Anda tidak dapat menghapus akun sendiri' : 'Hapus' }}"
                                            ><x-heroicon name="trash" class="size-4 2xl:hidden" /><span class="sr-only 2xl:not-sr-only">Hapus</span></button>
                                        @endcan
                                        @if ($user['id'] !== $currentUserId && auth()->user()->can('edit-users'))
                                            @if ($user['status'] !== 'approved')
                                                <button type="button" class="btn px-2" data-variant="outline" data-size="sm" wire:click="setStatus('{{ $user['uuid'] }}', 'approved')" title="Setujui"><x-heroicon name="check-circle" class="size-4" /><span class="sr-only">Setujui</span></button>
                                            @endif
                                            <button type="button" class="btn px-2" data-variant="outline" data-size="sm"
                                                x-on:click="$dispatch('confirm-delete', { title: 'Atur ulang kata sandi', label: 'Atur ulang kata sandi', message: @js('Atur ulang kata sandi '.$user['nama_lengkap'].' ke kata sandi bawaan?'), action: () => $wire.resetPassword('{{ $user['uuid'] }}') })"
                                                title="Atur ulang kata sandi"><x-heroicon name="key" class="size-4" /><span class="sr-only">Atur ulang kata sandi</span></button>
                                            @if ($user['status'] !== 'rejected')
                                                <button type="button" class="btn px-2" data-variant="outline" data-size="sm"
                                                    x-on:click="$dispatch('confirm-delete', { title: 'Tolak pengguna', label: 'Tolak', message: @js('Tolak '.$user['nama_lengkap'].'? Pengguna ini tidak akan bisa masuk lagi.'), action: () => $wire.setStatus('{{ $user['uuid'] }}', 'rejected') })"
                                                    title="Tolak"><x-heroicon name="x-circle" class="size-4" /><span class="sr-only">Tolak</span></button>
                                            @endif
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="whitespace-normal p-8 text-center text-muted-foreground">Pengguna tidak ditemukan.</td>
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

    @can('create-users')
        <livewire:settings.users.create />
    @endcan
</div>
