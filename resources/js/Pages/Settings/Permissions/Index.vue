<script setup>
import { ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'

const props = defineProps({
    permissions: { type: Array, default: () => [] },
    roles: { type: Array, default: () => [] },
    summary: { type: Object, default: () => ({}) },
    filters: { type: Object, default: () => ({}) },
})

const q = ref(props.filters.q || '')

const applyFilters = () => {
    const params = {}
    if (q.value.trim()) params.q = q.value.trim()
    router.get('/settings/permissions', params, { preserveState: true, preserveScroll: true, replace: true })
}

const resetFilters = () => {
    q.value = ''
    router.get('/settings/permissions', {}, { preserveState: true, preserveScroll: true, replace: true })
}

const deletePermission = (permission) => {
    if (!window.confirm(`Delete permission "${permission.name}"?`)) return
    router.delete(`/settings/permissions/${permission.id}`, { preserveScroll: true })
}
</script>

<template>
    <Head title="Permissions" />
    <div class="space-y-5">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="space-y-1">
                <h1 class="text-2xl font-semibold tracking-tight">Permissions</h1>
                <p class="text-sm text-muted-foreground">Manage permissions and the roles that receive them.</p>
            </div>
            <Link href="/settings/permissions/create" class="btn">+ Add Permission</Link>
        </div>

        <section class="card gap-0 overflow-hidden py-0" aria-labelledby="permissions-overview-heading">
            <div class="border-b px-4 py-4 md:px-5">
                <h2 id="permissions-overview-heading" class="text-sm font-semibold">Overview</h2>
                <p class="text-xs text-muted-foreground">Permission assignment coverage across roles.</p>
            </div>
            <div class="grid grid-cols-2 gap-px bg-border md:grid-cols-4">
                <div class="bg-background p-4">
                    <div class="text-xs font-medium text-muted-foreground">Total permissions</div>
                    <div class="mt-2 text-2xl font-semibold tabular-nums">{{ summary.total_permissions ?? 0 }}</div>
                    <div class="mt-2 text-xs text-muted-foreground">All defined permissions</div>
                </div>
                <div class="bg-background p-4">
                    <div class="text-xs font-medium text-muted-foreground">Assigned</div>
                    <div class="mt-2 text-2xl font-semibold tabular-nums">{{ summary.assigned_permissions ?? 0 }}</div>
                    <div class="mt-2 text-xs text-muted-foreground">Granted to at least one role</div>
                </div>
                <div class="bg-background p-4">
                    <div class="text-xs font-medium text-muted-foreground">Unassigned</div>
                    <div class="mt-2 text-2xl font-semibold tabular-nums">{{ summary.unassigned_permissions ?? 0 }}</div>
                    <div class="mt-2 text-xs text-muted-foreground">Not granted to any role</div>
                </div>
                <div class="bg-background p-4">
                    <div class="text-xs font-medium text-muted-foreground">Roles</div>
                    <div class="mt-2 text-2xl font-semibold tabular-nums">{{ summary.total_roles ?? 0 }}</div>
                    <div class="mt-2 text-xs text-muted-foreground">Roles available</div>
                </div>
            </div>
        </section>

        <div class="card gap-0 overflow-hidden py-0">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b px-4 py-3 md:px-5">
                <div>
                    <h2 class="text-sm font-semibold">Permission List</h2>
                    <p class="text-xs text-muted-foreground">{{ permissions.length }} permission(s)</p>
                </div>
                <form class="flex flex-wrap items-center gap-2" role="search" @submit.prevent="applyFilters">
                    <div class="relative w-full sm:w-72">
                        <svg class="pointer-events-none absolute left-2.5 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="8" />
                            <path d="m21 21-4.3-4.3" />
                        </svg>
                        <input v-model="q" type="search" name="q" class="input h-9 w-full pl-8" placeholder="Search permissions or roles..." aria-label="Search permissions" />
                    </div>
                    <button type="submit" class="btn" data-size="sm">Search</button>
                    <button v-if="filters.q" type="button" class="btn" data-variant="outline" data-size="sm" @click="resetFilters">Reset</button>
                </form>
            </div>
            <div class="overflow-x-auto px-0">
                <table class="table w-full min-w-[760px] text-sm">
                    <thead class="bg-muted/40 text-xs text-muted-foreground">
                        <tr class="border-b text-left">
                            <th class="w-[240px] p-3 font-medium">Permission</th>
                            <th class="p-3 font-medium">Roles</th>
                            <th class="w-[210px] p-3 font-medium">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="permission in permissions" :key="permission.id" class="border-b transition-colors last:border-0 hover:bg-muted/30">
                            <td class="whitespace-normal p-3">
                                <Link :href="`/settings/permissions/${permission.id}`" class="font-medium underline-offset-2 hover:underline">{{ permission.name }}</Link>
                            </td>
                            <td class="whitespace-normal p-3">
                                <div class="flex flex-wrap gap-1">
                                    <span v-for="role in permission.roles" :key="role.id" class="badge" data-variant="outline">{{ role.name }}</span>
                                    <span v-if="!permission.roles.length" class="text-xs text-muted-foreground">No roles assigned</span>
                                </div>
                            </td>
                            <td class="whitespace-normal p-3">
                                <div class="flex flex-wrap gap-1">
                                    <Link :href="`/settings/permissions/${permission.id}`" class="btn" data-variant="outline" data-size="sm">View</Link>
                                    <Link :href="`/settings/permissions/${permission.id}/edit`" class="btn" data-variant="outline" data-size="sm">Edit</Link>
                                    <button type="button" class="btn" data-variant="destructive" data-size="sm" :disabled="permission.roles_count > 0" :title="permission.roles_count > 0 ? 'Permission is still assigned to a role' : undefined" @click="deletePermission(permission)">Delete</button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!permissions.length">
                            <td colspan="3" class="p-8 text-center text-muted-foreground">No permissions found.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>
