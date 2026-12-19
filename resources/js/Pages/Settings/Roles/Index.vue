<script setup>
import { ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'

const props = defineProps({
    roles: { type: Array, default: () => [] },
    permissions: { type: Array, default: () => [] },
    summary: { type: Object, default: () => ({}) },
    filters: { type: Object, default: () => ({}) },
})

const q = ref(props.filters.q || '')

const applyFilters = () => {
    const params = {}
    if (q.value.trim()) params.q = q.value.trim()
    router.get('/settings/roles', params, { preserveState: true, preserveScroll: true, replace: true })
}

const resetFilters = () => {
    q.value = ''
    router.get('/settings/roles', {}, { preserveState: true, preserveScroll: true, replace: true })
}

const deleteRole = (role) => {
    if (!window.confirm(`Delete role "${role.name}"?`)) return
    router.delete(`/settings/roles/${role.id}`, { preserveScroll: true })
}
</script>

<template>
    <Head title="Roles" />
    <div class="space-y-5">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="space-y-1">
                <h1 class="text-2xl font-semibold tracking-tight">Roles</h1>
                <p class="text-sm text-muted-foreground">Manage roles and the permissions assigned to each role.</p>
            </div>
            <Link href="/settings/roles/create" class="btn">+ Add Role</Link>
        </div>

        <section class="card gap-0 overflow-hidden py-0" aria-labelledby="roles-overview-heading">
            <div class="border-b px-4 py-4 md:px-5">
                <h2 id="roles-overview-heading" class="text-sm font-semibold">Overview</h2>
                <p class="text-xs text-muted-foreground">Role and permission coverage for access control.</p>
            </div>
            <div class="grid grid-cols-2 gap-px bg-border md:grid-cols-4">
                <div class="bg-background p-4">
                    <div class="text-xs font-medium text-muted-foreground">Total roles</div>
                    <div class="mt-2 text-2xl font-semibold tabular-nums">{{ summary.total_roles ?? 0 }}</div>
                    <div class="mt-2 text-xs text-muted-foreground">All configured roles</div>
                </div>
                <div class="bg-background p-4">
                    <div class="text-xs font-medium text-muted-foreground">Built-in roles</div>
                    <div class="mt-2 text-2xl font-semibold tabular-nums">{{ summary.protected_roles ?? 0 }}</div>
                    <div class="mt-2 text-xs text-muted-foreground">Protected system roles</div>
                </div>
                <div class="bg-background p-4">
                    <div class="text-xs font-medium text-muted-foreground">Custom roles</div>
                    <div class="mt-2 text-2xl font-semibold tabular-nums">{{ summary.custom_roles ?? 0 }}</div>
                    <div class="mt-2 text-xs text-muted-foreground">User-defined roles</div>
                </div>
                <div class="bg-background p-4">
                    <div class="text-xs font-medium text-muted-foreground">Permissions</div>
                    <div class="mt-2 text-2xl font-semibold tabular-nums">{{ summary.total_permissions ?? 0 }}</div>
                    <div class="mt-2 text-xs text-muted-foreground">Available permissions</div>
                </div>
            </div>
        </section>

        <div class="card gap-0 overflow-hidden py-0">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b px-4 py-3 md:px-5">
                <div>
                    <h2 class="text-sm font-semibold">Role List</h2>
                    <p class="text-xs text-muted-foreground">{{ roles.length }} role(s)</p>
                </div>
                <form class="flex flex-wrap items-center gap-2" role="search" @submit.prevent="applyFilters">
                    <div class="relative w-full sm:w-72">
                        <svg class="pointer-events-none absolute left-2.5 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="8" />
                            <path d="m21 21-4.3-4.3" />
                        </svg>
                        <input v-model="q" type="search" name="q" class="input h-9 w-full pl-8" placeholder="Search roles or permissions..." aria-label="Search roles" />
                    </div>
                    <button type="submit" class="btn" data-size="sm">Search</button>
                    <button v-if="filters.q" type="button" class="btn" data-variant="outline" data-size="sm" @click="resetFilters">Reset</button>
                </form>
            </div>
            <div class="overflow-x-auto px-0">
                <table class="table w-full min-w-[760px] text-sm">
                    <thead class="bg-muted/40 text-xs text-muted-foreground">
                        <tr class="border-b text-left">
                            <th class="w-[200px] p-3 font-medium">Role</th>
                            <th class="p-3 font-medium">Permissions</th>
                            <th class="w-[100px] p-3 font-medium">Users</th>
                            <th class="w-[210px] p-3 font-medium">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="role in roles" :key="role.id" class="border-b transition-colors last:border-0 hover:bg-muted/30">
                            <td class="whitespace-normal p-3">
                                <Link :href="`/settings/roles/${role.id}`" class="font-medium underline-offset-2 hover:underline">{{ role.name }}</Link>
                                <div v-if="role.is_protected" class="mt-1"><span class="badge" data-variant="secondary">Built-in</span></div>
                            </td>
                            <td class="whitespace-normal p-3">
                                <div class="flex flex-wrap gap-1">
                                    <span v-for="permission in role.permissions" :key="permission" class="badge" data-variant="outline">{{ permission }}</span>
                                    <span v-if="!role.permissions.length" class="text-xs text-muted-foreground">No permissions assigned</span>
                                </div>
                            </td>
                            <td class="whitespace-nowrap p-3 tabular-nums">{{ role.users_count }}</td>
                            <td class="whitespace-normal p-3">
                                <div class="flex flex-wrap gap-1">
                                    <Link :href="`/settings/roles/${role.id}`" class="btn" data-variant="outline" data-size="sm">View</Link>
                                    <Link :href="`/settings/roles/${role.id}/edit`" class="btn" data-variant="outline" data-size="sm">Edit</Link>
                                    <button type="button" class="btn" data-variant="destructive" data-size="sm" :disabled="role.is_protected" :title="role.is_protected ? 'Built-in roles cannot be deleted' : undefined" @click="deleteRole(role)">Delete</button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!roles.length">
                            <td colspan="4" class="p-8 text-center text-muted-foreground">No roles found.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>
