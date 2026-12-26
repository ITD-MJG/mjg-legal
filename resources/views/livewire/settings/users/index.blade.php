@php
    $currentUserId = auth()->id();
@endphp

<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="space-y-1">
            <h1 class="text-2xl font-semibold tracking-tight">Pengguna</h1>
        </div>
        <a href="{{ route('settings.users.create') }}" class="btn">+ Tambah pengguna</a>
    </div>

    <section class="card gap-0 overflow-hidden py-0">
        <header class="flex flex-wrap items-center justify-between gap-3 border-b px-4 py-3 md:px-5">
            <form class="flex w-full flex-wrap items-center gap-2 sm:w-auto" role="search" wire:submit="applyFilters">
                <div class="relative w-full sm:w-56">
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
                </div>
                <select wire:model="role" name="role" class="select w-40" aria-label="Filter peran">
                    <option value="">Semua peran</option>
                    @foreach ($roles as $roleOption)
                        <option value="{{ $roleOption['name'] }}">{{ $roleOption['name'] }}</option>
                    @endforeach
                </select>
                <select wire:model="status" name="status" class="select w-40" aria-label="Filter status">
                    <option value="">Semua status</option>
                    @foreach ($statuses as $statusOption)
                        <option value="{{ $statusOption }}">{{ \App\Enums\AccountStatus::tryFrom($statusOption)?->label() ?? $statusOption }}</option>
                    @endforeach
                </select>
                <button type="submit" class="btn" data-size="sm">Filter</button>
                @if ($filters['q'] !== '' || $filters['role'] !== '' || $filters['status'] !== '')
                    <button type="button" class="btn" data-variant="outline" data-size="sm" wire:click="resetFilters">Atur ulang</button>
                @endif
            </form>
        </header>

        <div class="overflow-x-auto rounded-b-xl px-0">
            <div class="table-container">
                <table class="table w-full min-w-[860px] text-sm">
                    <thead class="bg-muted/40 text-xs text-muted-foreground">
                        <tr class="border-b text-left hover:bg-transparent">
                            <th class="p-3 font-medium">Pengguna</th>
                            <th class="p-3 font-medium">Dept</th>
                            <th class="p-3 font-medium">Peran</th>
                            <th class="p-3 font-medium">Status</th>
                            <th class="w-[260px] p-3 font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($users as $user)
                            <tr wire:key="user-{{ $user['uuid'] }}" data-href="{{ route('settings.users.show', ['user' => $user['uuid']]) }}" class="cursor-pointer border-b transition-colors last:border-0 hover:bg-muted/30">
                                <td class="whitespace-normal p-3">
                                    <a href="{{ route('settings.users.show', ['user' => $user['uuid']]) }}" class="font-medium underline-offset-2 hover:underline">{{ $user['nama_lengkap'] }}</a>
                                    <div class="mt-0.5 text-xs text-muted-foreground">
                                        {{ $user['kode_singkatan'] }}@if ($user['email']) <span>&middot; {{ $user['email'] }}</span>@endif
                                    </div>
                                </td>
                                <td class="whitespace-normal p-3">{{ $user['departemen_default'] ?: '—' }}</td>
                                <td class="whitespace-normal p-3">
                                    <div class="flex flex-wrap gap-1">
                                        @forelse ($user['roles'] as $userRole)
                                            <a href="{{ route('settings.roles.show', ['role' => $userRole['id']]) }}" class="underline-offset-2 hover:underline">{{ $userRole['name'] }}</a>
                                        @empty
                                            <span class="text-xs text-muted-foreground">Belum ada peran</span>
                                        @endforelse
                                    </div>
                                </td>
                                <td class="whitespace-normal p-3">
                                    @if ($user['status'] === 'approved')
                                        {{ \App\Enums\AccountStatus::tryFrom($user['status'])?->label() ?? $user['status'] }}
                                    @else
                                        <span class="badge" data-variant="{{ $user['status'] === 'pending' ? 'outline' : 'destructive' }}">{{ \App\Enums\AccountStatus::tryFrom($user['status'])?->label() ?? $user['status'] }}</span>
                                    @endif
                                </td>
                                <td class="cursor-default whitespace-nowrap p-3" data-no-row-click>
                                    <div class="flex items-center gap-1">
                                        <a href="{{ route('settings.users.show', ['user' => $user['uuid']]) }}" class="btn" data-variant="outline" data-size="sm">Lihat</a>
                                        <a href="{{ route('settings.users.edit', ['user' => $user['uuid']]) }}" class="btn" data-variant="outline" data-size="sm">Ubah</a>
                                        <button
                                            type="button"
                                            class="btn"
                                            data-variant="destructive"
                                            data-size="sm"
                                            x-on:click="$dispatch('confirm-delete', { message: @js('Hapus pengguna '.$user['nama_lengkap'].'? Tindakan ini tidak dapat dibatalkan.'), action: () => $wire.delete('{{ $user['uuid'] }}') })"
                                            @disabled($user['id'] === $currentUserId)
                                            @if ($user['id'] === $currentUserId) title="Anda tidak dapat menghapus akun sendiri" @endif
                                        >Hapus</button>
                                        @if ($user['id'] !== $currentUserId)
                                            <x-row-menu :id="'user-menu-row-'.$user['uuid']">
                                                @if ($user['status'] !== 'approved')
                                                    <button type="button" class="btn" data-variant="ghost" data-size="sm" wire:click="setStatus('{{ $user['uuid'] }}', 'approved')">Setujui</button>
                                                @endif
                                                <button type="button" class="btn" data-variant="ghost" data-size="sm"
                                                    x-on:click="$dispatch('confirm-delete', { title: 'Atur ulang kata sandi', label: 'Atur ulang kata sandi', message: @js('Atur ulang kata sandi '.$user['nama_lengkap'].' ke kata sandi bawaan?'), action: () => $wire.resetPassword('{{ $user['uuid'] }}') })">Atur ulang kata sandi</button>
                                                @if ($user['status'] !== 'rejected')
                                                    <button type="button" class="btn" data-variant="ghost" data-size="sm"
                                                        x-on:click="$dispatch('confirm-delete', { title: 'Tolak pengguna', label: 'Tolak', message: @js('Tolak '.$user['nama_lengkap'].'? Pengguna ini tidak akan bisa masuk lagi.'), action: () => $wire.setStatus('{{ $user['uuid'] }}', 'rejected') })">Tolak</button>
                                                @endif
                                            </x-row-menu>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="whitespace-normal p-8 text-center text-muted-foreground">Pengguna tidak ditemukan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</div>
