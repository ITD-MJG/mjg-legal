<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="space-y-1">
            <h1 class="text-2xl font-semibold tracking-tight">Permissions</h1>
            <p class="text-sm text-muted-foreground">Manage permissions and the roles that receive them.</p>
        </div>
        <a href="{{ route('settings.permissions.create') }}" class="btn">+ Add Permission</a>
    </div>

    <section class="card gap-0 overflow-hidden py-0" aria-labelledby="permissions-overview-heading">
        <header class="border-b px-4 py-4 md:px-5">
            <h2 id="permissions-overview-heading" class="text-sm font-semibold">Overview</h2>
            <p class="text-xs text-muted-foreground">Permission assignment coverage across roles.</p>
        </header>
        <div class="grid grid-cols-2 gap-px bg-border p-0 md:grid-cols-4">
            <div class="bg-background p-4">
                <div class="text-xs font-medium text-muted-foreground">Total permissions</div>
                <div class="mt-2 text-2xl font-semibold tabular-nums">{{ $summary['total_permissions'] ?? 0 }}</div>
                <div class="mt-2 text-xs text-muted-foreground">All defined permissions</div>
            </div>
            <div class="bg-background p-4">
                <div class="text-xs font-medium text-muted-foreground">Assigned</div>
                <div class="mt-2 text-2xl font-semibold tabular-nums">{{ $summary['assigned_permissions'] ?? 0 }}</div>
                <div class="mt-2 text-xs text-muted-foreground">Granted to at least one role</div>
            </div>
            <div class="bg-background p-4">
                <div class="text-xs font-medium text-muted-foreground">Unassigned</div>
                <div class="mt-2 text-2xl font-semibold tabular-nums">{{ $summary['unassigned_permissions'] ?? 0 }}</div>
                <div class="mt-2 text-xs text-muted-foreground">Not granted to any role</div>
            </div>
            <div class="bg-background p-4">
                <div class="text-xs font-medium text-muted-foreground">Roles</div>
                <div class="mt-2 text-2xl font-semibold tabular-nums">{{ $summary['total_roles'] ?? 0 }}</div>
                <div class="mt-2 text-xs text-muted-foreground">Roles available</div>
            </div>
        </div>
    </section>

    <section class="card gap-0 overflow-hidden py-0">
        <header class="flex flex-wrap items-center justify-between gap-3 border-b px-4 py-3 md:px-5">
            <div>
                <h2 class="text-sm font-semibold">Permission List</h2>
                <p class="text-xs text-muted-foreground">{{ count($permissions) }} permission(s)</p>
            </div>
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
                        placeholder="Search permissions or roles..."
                        aria-label="Search permissions"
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
                            <th class="w-[240px] p-3 font-medium">Permission</th>
                            <th class="p-3 font-medium">Roles</th>
                            <th class="w-[210px] p-3 font-medium">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($permissions as $permission)
                            <tr wire:key="permission-{{ $permission['id'] }}" class="border-b transition-colors last:border-0 hover:bg-muted/30">
                                <td class="whitespace-normal p-3">
                                    <a href="{{ route('settings.permissions.show', ['permission' => $permission['id']]) }}" class="font-medium underline-offset-2 hover:underline">{{ $permission['name'] }}</a>
                                </td>
                                <td class="whitespace-normal p-3">
                                    <div class="flex flex-wrap gap-1">
                                        @forelse ($permission['roles'] as $role)
                                            <span class="badge" data-variant="outline">{{ $role['name'] }}</span>
                                        @empty
                                            <span class="text-xs text-muted-foreground">No roles assigned</span>
                                        @endforelse
                                    </div>
                                </td>
                                <td class="whitespace-normal p-3">
                                    <div class="flex flex-wrap gap-1">
                                        <a href="{{ route('settings.permissions.show', ['permission' => $permission['id']]) }}" class="btn" data-variant="outline" data-size="sm">View</a>
                                        <a href="{{ route('settings.permissions.edit', ['permission' => $permission['id']]) }}" class="btn" data-variant="outline" data-size="sm">Edit</a>
                                        <button
                                            type="button"
                                            class="btn"
                                            data-variant="destructive"
                                            data-size="sm"
                                            x-on:click="$dispatch('confirm-delete', { message: @js('Delete permission '.$permission['name'].'? This cannot be undone.'), action: () => $wire.delete({{ $permission['id'] }}) })"
                                            @disabled($permission['roles_count'] > 0)
                                            @if ($permission['roles_count'] > 0) title="Permission is still assigned to a role" @endif
                                        >Delete</button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="whitespace-normal p-8 text-center text-muted-foreground">No permissions found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</div>
