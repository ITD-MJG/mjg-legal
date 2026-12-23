<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="space-y-1">
            <h1 class="text-2xl font-semibold tracking-tight">Roles</h1>
            <p class="text-sm text-muted-foreground">Manage roles and the permissions assigned to each role.</p>
        </div>
        <a href="{{ route('settings.roles.create') }}" class="btn">+ Add Role</a>
    </div>

    <section class="card gap-0 overflow-hidden py-0" aria-labelledby="roles-overview-heading">
        <header class="border-b px-4 py-4 md:px-5">
            <h2 id="roles-overview-heading" class="text-sm font-semibold">Overview</h2>
            <p class="text-xs text-muted-foreground">Role and permission coverage for access control.</p>
        </header>
        <div class="grid grid-cols-2 gap-px bg-border p-0 md:grid-cols-4">
            <div class="bg-background p-4">
                <div class="text-xs font-medium text-muted-foreground">Total roles</div>
                <div class="mt-2 text-2xl font-semibold tabular-nums">{{ $summary['total_roles'] ?? 0 }}</div>
                <div class="mt-2 text-xs text-muted-foreground">All configured roles</div>
            </div>
            <div class="bg-background p-4">
                <div class="text-xs font-medium text-muted-foreground">Built-in roles</div>
                <div class="mt-2 text-2xl font-semibold tabular-nums">{{ $summary['protected_roles'] ?? 0 }}</div>
                <div class="mt-2 text-xs text-muted-foreground">Protected system roles</div>
            </div>
            <div class="bg-background p-4">
                <div class="text-xs font-medium text-muted-foreground">Custom roles</div>
                <div class="mt-2 text-2xl font-semibold tabular-nums">{{ $summary['custom_roles'] ?? 0 }}</div>
                <div class="mt-2 text-xs text-muted-foreground">User-defined roles</div>
            </div>
            <div class="bg-background p-4">
                <div class="text-xs font-medium text-muted-foreground">Permissions</div>
                <div class="mt-2 text-2xl font-semibold tabular-nums">{{ $summary['total_permissions'] ?? 0 }}</div>
                <div class="mt-2 text-xs text-muted-foreground">Available permissions</div>
            </div>
        </div>
    </section>

    <section class="card gap-0 overflow-hidden py-0">
        <header class="flex flex-wrap items-center justify-between gap-3 border-b px-4 py-3 md:px-5">
            <div>
                <h2 class="text-sm font-semibold">Role List</h2>
                <p class="text-xs text-muted-foreground">{{ count($roles) }} role(s)</p>
            </div>
            <form class="flex w-full flex-wrap items-center gap-2 sm:w-auto" role="search" wire:submit="applyFilters">
                <div class="relative w-full sm:w-72">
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
                        placeholder="Search roles or permissions..."
                        aria-label="Search roles"
                    >
                </div>
                <button type="submit" class="btn" data-size="sm">Search</button>
                @if ($filters['q'] !== '')
                    <button type="button" class="btn" data-variant="outline" data-size="sm" wire:click="resetFilters">Reset</button>
                @endif
            </form>
        </header>

        <div class="overflow-x-auto rounded-b-xl px-0">
            <div class="table-container">
                <table class="table w-full min-w-[760px] text-sm">
                    <thead class="bg-muted/40 text-xs text-muted-foreground">
                        <tr class="border-b text-left hover:bg-transparent">
                            <th class="w-[200px] p-3 font-medium">Role</th>
                            <th class="p-3 font-medium">Permissions</th>
                            <th class="w-[100px] p-3 font-medium">Users</th>
                            <th class="w-[210px] p-3 font-medium">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($roles as $role)
                            <tr wire:key="role-{{ $role['id'] }}" class="border-b transition-colors last:border-0 hover:bg-muted/30">
                                <td class="whitespace-normal p-3">
                                    <a href="{{ route('settings.roles.show', ['role' => $role['id']]) }}" class="font-medium underline-offset-2 hover:underline">{{ $role['name'] }}</a>
                                    @if ($role['is_protected'])
                                        <div class="mt-1"><span class="badge" data-variant="secondary">Built-in</span></div>
                                    @endif
                                </td>
                                <td class="whitespace-normal p-3">
                                    <div class="flex flex-wrap gap-1">
                                        @forelse ($role['permissions'] as $permission)
                                            <span class="badge" data-variant="outline">{{ $permission }}</span>
                                        @empty
                                            <span class="text-xs text-muted-foreground">No permissions assigned</span>
                                        @endforelse
                                    </div>
                                </td>
                                <td class="whitespace-nowrap p-3 tabular-nums">{{ $role['users_count'] }}</td>
                                <td class="whitespace-normal p-3">
                                    <div class="flex flex-wrap gap-1">
                                        <a href="{{ route('settings.roles.show', ['role' => $role['id']]) }}" class="btn" data-variant="outline" data-size="sm">View</a>
                                        <a href="{{ route('settings.roles.edit', ['role' => $role['id']]) }}" class="btn" data-variant="outline" data-size="sm">Edit</a>
                                        <button
                                            type="button"
                                            class="btn"
                                            data-variant="destructive"
                                            data-size="sm"
                                            x-on:click="$dispatch('confirm-delete', { message: @js('Delete role '.$role['name'].'? This cannot be undone.'), action: () => $wire.delete({{ $role['id'] }}) })"
                                            @disabled($role['is_protected'])
                                            @if ($role['is_protected']) title="Built-in roles cannot be deleted" @endif
                                        >Delete</button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="whitespace-normal p-8 text-center text-muted-foreground">No roles found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</div>
