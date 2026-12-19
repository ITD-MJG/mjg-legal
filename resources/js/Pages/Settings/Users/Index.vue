<script setup>
import { ref, watch } from 'vue'
import { Head, Link, router, usePage } from '@inertiajs/vue3'

const props = defineProps({
    users: { type: Array, default: () => [] },
    roles: { type: Array, default: () => [] },
    statuses: { type: Array, default: () => [] },
    summary: { type: Object, default: () => ({}) },
    filters: { type: Object, default: () => ({}) },
})

const page = usePage()
const currentUserId = page.props.auth?.user?.id

const q = ref(props.filters.q || '')
const role = ref(props.filters.role || '')
const status = ref(props.filters.status || '')

watch(() => props.filters, (next) => {
    q.value = next.q || ''
    role.value = next.role || ''
    status.value = next.status || ''
})

const applyFilters = () => {
    const params = {}
    if (q.value.trim()) params.q = q.value.trim()
    if (role.value) params.role = role.value
    if (status.value) params.status = status.value
    router.get('/settings/users', params, { preserveState: true, preserveScroll: true, replace: true })
}

const resetFilters = () => {
    q.value = ''
    role.value = ''
    status.value = ''
    router.get('/settings/users', {}, { preserveState: true, preserveScroll: true, replace: true })
}

const deleteUser = (user) => {
    if (!window.confirm(`Delete user "${user.nama_lengkap}"?`)) return
    router.delete(`/settings/users/${user.id}`, { preserveScroll: true })
}
</script>

<template>
    <Head title="Users" />
    <div class="space-y-5">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="space-y-1">
                <h1 class="text-2xl font-semibold tracking-tight">Users</h1>
                <p class="text-sm text-muted-foreground">Manage user accounts and their role assignments.</p>
            </div>
            <Link href="/settings/users/create" class="btn">+ Add User</Link>
        </div>

        <section class="card gap-0 overflow-hidden py-0" aria-labelledby="users-overview-heading">
            <div class="border-b px-4 py-4 md:px-5">
                <h2 id="users-overview-heading" class="text-sm font-semibold">Overview</h2>
                <p class="text-xs text-muted-foreground">Account status and role coverage across the workspace.</p>
            </div>
            <div class="grid grid-cols-2 gap-px bg-border md:grid-cols-4">
                <div class="bg-background p-4">
                    <div class="text-xs font-medium text-muted-foreground">Total users</div>
                    <div class="mt-2 text-2xl font-semibold tabular-nums">{{ summary.total_users ?? 0 }}</div>
                    <div class="mt-2 text-xs text-muted-foreground">All registered accounts</div>
                </div>
                <div class="bg-background p-4">
                    <div class="text-xs font-medium text-muted-foreground">Approved</div>
                    <div class="mt-2 text-2xl font-semibold tabular-nums">{{ summary.approved_users ?? 0 }}</div>
                    <div class="mt-2 text-xs text-muted-foreground">Accounts with access</div>
                </div>
                <div class="bg-background p-4">
                    <div class="text-xs font-medium text-muted-foreground">Pending</div>
                    <div class="mt-2 text-2xl font-semibold tabular-nums">{{ summary.pending_users ?? 0 }}</div>
                    <div class="mt-2 text-xs text-muted-foreground">Awaiting approval</div>
                </div>
                <div class="bg-background p-4">
                    <div class="text-xs font-medium text-muted-foreground">Roles</div>
                    <div class="mt-2 text-2xl font-semibold tabular-nums">{{ summary.total_roles ?? 0 }}</div>
                    <div class="mt-2 text-xs text-muted-foreground">Assignable roles</div>
                </div>
            </div>
        </section>

        <div class="card gap-0 overflow-hidden py-0">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b px-4 py-3 md:px-5">
                <div>
                    <h2 class="text-sm font-semibold">User List</h2>
                    <p class="text-xs text-muted-foreground">{{ users.length }} user(s)</p>
                </div>
                <form class="flex flex-wrap items-center gap-2" role="search" @submit.prevent="applyFilters">
                    <div class="relative w-full sm:w-56">
                        <svg class="pointer-events-none absolute left-2.5 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="8" />
                            <path d="m21 21-4.3-4.3" />
                        </svg>
                        <input v-model="q" type="search" name="q" class="input h-9 w-full pl-8" placeholder="Search users..." aria-label="Search users" />
                    </div>
                    <select v-model="role" name="role" class="input h-9 w-40" aria-label="Filter by role">
                        <option value="">All roles</option>
                        <option v-for="roleOption in roles" :key="roleOption.name" :value="roleOption.name">{{ roleOption.name }}</option>
                    </select>
                    <select v-model="status" name="status" class="input h-9 w-40" aria-label="Filter by status">
                        <option value="">All statuses</option>
                        <option v-for="statusOption in statuses" :key="statusOption" :value="statusOption">{{ statusOption }}</option>
                    </select>
                    <button type="submit" class="btn" data-size="sm">Filter</button>
                    <button v-if="filters.q || filters.role || filters.status" type="button" class="btn" data-variant="outline" data-size="sm" @click="resetFilters">Reset</button>
                </form>
            </div>
            <div class="overflow-x-auto px-0">
                <table class="table w-full min-w-[860px] text-sm">
                    <thead class="bg-muted/40 text-xs text-muted-foreground">
                        <tr class="border-b text-left">
                            <th class="p-3 font-medium">User</th>
                            <th class="p-3 font-medium">Department</th>
                            <th class="p-3 font-medium">Role</th>
                            <th class="p-3 font-medium">Status</th>
                            <th class="w-[190px] p-3 font-medium">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="user in users" :key="user.id" class="border-b transition-colors last:border-0 hover:bg-muted/30">
                            <td class="whitespace-normal p-3">
                                <Link :href="`/settings/users/${user.id}`" class="font-medium underline-offset-2 hover:underline">{{ user.nama_lengkap }}</Link>
                                <div class="mt-0.5 text-xs text-muted-foreground">{{ user.kode_singkatan }}<span v-if="user.email"> · {{ user.email }}</span></div>
                            </td>
                            <td class="whitespace-normal p-3">{{ user.departemen_default || '—' }}</td>
                            <td class="whitespace-normal p-3">
                                <div class="flex flex-wrap gap-1">
                                    <Link v-for="userRole in user.roles" :key="userRole.id" :href="`/settings/roles/${userRole.id}`" class="badge" data-variant="secondary">{{ userRole.name }}</Link>
                                    <span v-if="!user.roles.length" class="text-xs text-muted-foreground">No role</span>
                                </div>
                                <div class="mt-1 text-xs text-muted-foreground">{{ user.permissions_count }} permission(s)</div>
                            </td>
                            <td class="whitespace-normal p-3">
                                <span class="badge" :data-variant="user.status === 'approved' ? 'secondary' : user.status === 'pending' ? 'outline' : 'destructive'">{{ user.status }}</span>
                            </td>
                            <td class="whitespace-normal p-3">
                                <div class="flex flex-wrap gap-1">
                                    <Link :href="`/settings/users/${user.id}`" class="btn" data-variant="outline" data-size="sm">View</Link>
                                    <Link :href="`/settings/users/${user.id}/edit`" class="btn" data-variant="outline" data-size="sm">Edit</Link>
                                    <button
                                        type="button"
                                        class="btn"
                                        data-variant="destructive"
                                        data-size="sm"
                                        :disabled="user.id === currentUserId"
                                        :title="user.id === currentUserId ? 'You cannot delete your own account' : undefined"
                                        @click="deleteUser(user)"
                                    >Delete</button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!users.length">
                            <td colspan="5" class="p-8 text-center text-muted-foreground">No users found.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>
