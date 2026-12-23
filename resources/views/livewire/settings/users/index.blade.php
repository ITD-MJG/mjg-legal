@php
    $currentUserId = auth()->id();
@endphp

<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="space-y-1">
            <h1 class="text-2xl font-semibold tracking-tight">Users</h1>
            <p class="text-sm text-muted-foreground">Manage user accounts and their role assignments.</p>
        </div>
        <a href="{{ route('settings.users.create') }}" class="btn">+ Add User</a>
    </div>

    <section class="card gap-0 overflow-hidden py-0" aria-labelledby="users-overview-heading">
        <header class="border-b px-4 py-4 md:px-5">
            <h2 id="users-overview-heading" class="text-sm font-semibold">Overview</h2>
            <p class="text-xs text-muted-foreground">Account status and role coverage across the workspace.</p>
        </header>
        <div class="grid grid-cols-2 gap-px bg-border p-0 md:grid-cols-4">
            <div class="bg-background p-4">
                <div class="text-xs font-medium text-muted-foreground">Total users</div>
                <div class="mt-2 text-2xl font-semibold tabular-nums">{{ $summary['total_users'] ?? 0 }}</div>
                <div class="mt-2 text-xs text-muted-foreground">All registered accounts</div>
            </div>
            <div class="bg-background p-4">
                <div class="text-xs font-medium text-muted-foreground">Approved</div>
                <div class="mt-2 text-2xl font-semibold tabular-nums">{{ $summary['approved_users'] ?? 0 }}</div>
                <div class="mt-2 text-xs text-muted-foreground">Accounts with access</div>
            </div>
            <div class="bg-background p-4">
                <div class="text-xs font-medium text-muted-foreground">Pending</div>
                <div class="mt-2 text-2xl font-semibold tabular-nums">{{ $summary['pending_users'] ?? 0 }}</div>
                <div class="mt-2 text-xs text-muted-foreground">Awaiting approval</div>
            </div>
            <div class="bg-background p-4">
                <div class="text-xs font-medium text-muted-foreground">Roles</div>
                <div class="mt-2 text-2xl font-semibold tabular-nums">{{ $summary['total_roles'] ?? 0 }}</div>
                <div class="mt-2 text-xs text-muted-foreground">Assignable roles</div>
            </div>
        </div>
    </section>

    <section class="card gap-0 overflow-hidden py-0">
        <header class="flex flex-wrap items-center justify-between gap-3 border-b px-4 py-3 md:px-5">
            <div>
                <h2 class="text-sm font-semibold">User List</h2>
                <p class="text-xs text-muted-foreground">{{ count($users) }} user(s)</p>
            </div>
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
                        placeholder="Search users..."
                        aria-label="Search users"
                    >
                </div>
                <select wire:model="role" name="role" class="select w-40" aria-label="Filter by role">
                    <option value="">All roles</option>
                    @foreach ($roles as $roleOption)
                        <option value="{{ $roleOption['name'] }}">{{ $roleOption['name'] }}</option>
                    @endforeach
                </select>
                <select wire:model="status" name="status" class="select w-40" aria-label="Filter by status">
                    <option value="">All statuses</option>
                    @foreach ($statuses as $statusOption)
                        <option value="{{ $statusOption }}">{{ $statusOption }}</option>
                    @endforeach
                </select>
                <button type="submit" class="btn" data-size="sm">Filter</button>
                @if ($filters['q'] !== '' || $filters['role'] !== '' || $filters['status'] !== '')
                    <button type="button" class="btn" data-variant="outline" data-size="sm" wire:click="resetFilters">Reset</button>
                @endif
            </form>
        </header>

        <div class="overflow-x-auto rounded-b-xl px-0">
            <div class="table-container">
                <table class="table w-full min-w-[860px] text-sm">
                    <thead class="bg-muted/40 text-xs text-muted-foreground">
                        <tr class="border-b text-left hover:bg-transparent">
                            <th class="p-3 font-medium">User</th>
                            <th class="p-3 font-medium">Department</th>
                            <th class="p-3 font-medium">Role</th>
                            <th class="p-3 font-medium">Status</th>
                            <th class="w-[260px] p-3 font-medium">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($users as $user)
                            <tr wire:key="user-{{ $user['uuid'] }}" class="border-b transition-colors last:border-0 hover:bg-muted/30">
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
                                            <a href="{{ route('settings.roles.show', ['role' => $userRole['id']]) }}" class="badge" data-variant="secondary">{{ $userRole['name'] }}</a>
                                        @empty
                                            <span class="text-xs text-muted-foreground">No role</span>
                                        @endforelse
                                    </div>
                                    <div class="mt-1 text-xs text-muted-foreground">{{ $user['permissions_count'] }} permission(s)</div>
                                </td>
                                <td class="whitespace-normal p-3">
                                    <span class="badge" data-variant="{{ $user['status'] === 'approved' ? 'secondary' : ($user['status'] === 'pending' ? 'outline' : 'destructive') }}">{{ $user['status'] }}</span>
                                </td>
                                <td class="whitespace-normal p-3">
                                    <div class="flex flex-wrap gap-1">
                                        <a href="{{ route('settings.users.show', ['user' => $user['uuid']]) }}" class="btn" data-variant="outline" data-size="sm">View</a>
                                        <a href="{{ route('settings.users.edit', ['user' => $user['uuid']]) }}" class="btn" data-variant="outline" data-size="sm">Edit</a>
                                        @if ($user['id'] !== $currentUserId)
                                            @if ($user['status'] !== 'approved')
                                                <button type="button" class="btn" data-variant="outline" data-size="sm" wire:click="setStatus('{{ $user['uuid'] }}', 'approved')">Approve</button>
                                            @endif
                                            <button type="button" class="btn" data-variant="outline" data-size="sm"
                                                x-on:click="$dispatch('confirm-delete', { title: 'Reset password', label: 'Reset Password', message: @js('Reset the password of '.$user['nama_lengkap'].' to the default password?'), action: () => $wire.resetPassword('{{ $user['uuid'] }}') })">Reset Password</button>
                                            @if ($user['status'] !== 'rejected')
                                                <button type="button" class="btn" data-variant="outline" data-size="sm"
                                                    x-on:click="$dispatch('confirm-delete', { title: 'Reject user', label: 'Reject', message: @js('Reject '.$user['nama_lengkap'].'? They will no longer be able to sign in.'), action: () => $wire.setStatus('{{ $user['uuid'] }}', 'rejected') })">Reject</button>
                                            @endif
                                        @endif
                                        <button
                                            type="button"
                                            class="btn"
                                            data-variant="destructive"
                                            data-size="sm"
                                            x-on:click="$dispatch('confirm-delete', { message: @js('Delete user '.$user['nama_lengkap'].'? This cannot be undone.'), action: () => $wire.delete('{{ $user['uuid'] }}') })"
                                            @disabled($user['id'] === $currentUserId)
                                            @if ($user['id'] === $currentUserId) title="You cannot delete your own account" @endif
                                        >Delete</button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="whitespace-normal p-8 text-center text-muted-foreground">No users found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</div>
