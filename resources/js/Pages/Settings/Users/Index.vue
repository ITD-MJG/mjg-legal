<script setup>
import { ref, watch } from 'vue'
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import { Badge } from '@/Components/ui/badge'
import { Button } from '@/Components/ui/button'
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/Components/ui/card'
import { Input } from '@/Components/ui/input'
import { NativeSelect, NativeSelectOption } from '@/Components/ui/native-select'
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/Components/ui/table'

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
    router.delete(`/settings/users/${user.uuid}`, { preserveScroll: true })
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
            <Button as-child>
                <Link href="/settings/users/create">+ Add User</Link>
            </Button>
        </div>

        <Card class="gap-0 overflow-hidden py-0" aria-labelledby="users-overview-heading">
            <CardHeader class="border-b px-4 py-4 md:px-5">
                <CardTitle id="users-overview-heading" class="text-sm font-semibold">Overview</CardTitle>
                <CardDescription class="text-xs">Account status and role coverage across the workspace.</CardDescription>
            </CardHeader>
            <CardContent class="grid grid-cols-2 gap-px bg-border p-0 md:grid-cols-4">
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
            </CardContent>
        </Card>

        <Card class="gap-0 overflow-hidden py-0">
            <CardHeader class="flex flex-wrap items-center justify-between gap-3 border-b px-4 py-3 md:px-5">
                <div>
                    <CardTitle class="text-sm font-semibold">User List</CardTitle>
                    <CardDescription class="text-xs">{{ users.length }} user(s)</CardDescription>
                </div>
                <form class="flex w-full flex-wrap items-center gap-2 sm:w-auto" role="search" @submit.prevent="applyFilters">
                    <div class="relative w-full sm:w-56">
                        <svg class="pointer-events-none absolute left-2.5 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="8" />
                            <path d="m21 21-4.3-4.3" />
                        </svg>
                        <Input v-model="q" type="search" name="q" class="w-full pl-8" placeholder="Search users..." aria-label="Search users" />
                    </div>
                    <NativeSelect v-model="role" name="role" class="w-40" aria-label="Filter by role">
                        <NativeSelectOption value="">All roles</NativeSelectOption>
                        <NativeSelectOption v-for="roleOption in roles" :key="roleOption.name" :value="roleOption.name">{{ roleOption.name }}</NativeSelectOption>
                    </NativeSelect>
                    <NativeSelect v-model="status" name="status" class="w-40" aria-label="Filter by status">
                        <NativeSelectOption value="">All statuses</NativeSelectOption>
                        <NativeSelectOption v-for="statusOption in statuses" :key="statusOption" :value="statusOption">{{ statusOption }}</NativeSelectOption>
                    </NativeSelect>
                    <Button type="submit" size="sm">Filter</Button>
                    <Button v-if="filters.q || filters.role || filters.status" type="button" variant="outline" size="sm" @click="resetFilters">Reset</Button>
                </form>
            </CardHeader>
            <Table class="min-w-[860px]">
                <TableHeader class="bg-muted/40 text-xs text-muted-foreground">
                    <TableRow class="border-b text-left">
                        <TableHead class="p-3 font-medium">User</TableHead>
                        <TableHead class="p-3 font-medium">Department</TableHead>
                        <TableHead class="p-3 font-medium">Role</TableHead>
                        <TableHead class="p-3 font-medium">Status</TableHead>
                        <TableHead class="w-[190px] p-3 font-medium">Actions</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow v-for="user in users" :key="user.id" class="border-b transition-colors last:border-0 hover:bg-muted/30">
                        <TableCell class="whitespace-normal p-3">
                            <Link :href="`/settings/users/${user.uuid}`" class="font-medium underline-offset-2 hover:underline">{{ user.nama_lengkap }}</Link>
                            <div class="mt-0.5 text-xs text-muted-foreground">{{ user.kode_singkatan }}<span v-if="user.email"> · {{ user.email }}</span></div>
                        </TableCell>
                        <TableCell class="whitespace-normal p-3">{{ user.departemen_default || '—' }}</TableCell>
                        <TableCell class="whitespace-normal p-3">
                            <div class="flex flex-wrap gap-1">
                                <Badge v-for="userRole in user.roles" :key="userRole.id" as-child variant="secondary">
                                    <Link :href="`/settings/roles/${userRole.id}`">{{ userRole.name }}</Link>
                                </Badge>
                                <span v-if="!user.roles.length" class="text-xs text-muted-foreground">No role</span>
                            </div>
                            <div class="mt-1 text-xs text-muted-foreground">{{ user.permissions_count }} permission(s)</div>
                        </TableCell>
                        <TableCell class="whitespace-normal p-3">
                            <Badge :variant="user.status === 'approved' ? 'secondary' : user.status === 'pending' ? 'outline' : 'destructive'">{{ user.status }}</Badge>
                        </TableCell>
                        <TableCell class="whitespace-normal p-3">
                            <div class="flex flex-wrap gap-1">
                                <Button as-child variant="outline" size="sm">
                                    <Link :href="`/settings/users/${user.uuid}`">View</Link>
                                </Button>
                                <Button as-child variant="outline" size="sm">
                                    <Link :href="`/settings/users/${user.uuid}/edit`">Edit</Link>
                                </Button>
                                <Button
                                    type="button"
                                    variant="destructive"
                                    size="sm"
                                    :disabled="user.id === currentUserId"
                                    :title="user.id === currentUserId ? 'You cannot delete your own account' : undefined"
                                    @click="deleteUser(user)"
                                >Delete</Button>
                            </div>
                        </TableCell>
                    </TableRow>
                    <TableRow v-if="!users.length">
                        <TableCell colspan="5" class="whitespace-normal p-8 text-center text-muted-foreground">No users found.</TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </Card>
    </div>
</template>
