<script setup>
import { ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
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
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/Components/ui/table'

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
            <Button as-child>
                <Link href="/settings/roles/create">+ Add Role</Link>
            </Button>
        </div>

        <Card class="gap-0 overflow-hidden py-0" aria-labelledby="roles-overview-heading">
            <CardHeader class="border-b px-4 py-4 md:px-5">
                <CardTitle id="roles-overview-heading" class="text-sm font-semibold">Overview</CardTitle>
                <CardDescription class="text-xs">Role and permission coverage for access control.</CardDescription>
            </CardHeader>
            <CardContent class="grid grid-cols-2 gap-px bg-border p-0 md:grid-cols-4">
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
            </CardContent>
        </Card>

        <Card class="gap-0 overflow-hidden py-0">
            <CardHeader class="flex flex-wrap items-center justify-between gap-3 border-b px-4 py-3 md:px-5">
                <div>
                    <CardTitle class="text-sm font-semibold">Role List</CardTitle>
                    <CardDescription class="text-xs">{{ roles.length }} role(s)</CardDescription>
                </div>
                <form class="flex w-full flex-wrap items-center gap-2 sm:w-auto" role="search" @submit.prevent="applyFilters">
                    <div class="relative w-full sm:w-72">
                        <svg class="pointer-events-none absolute left-2.5 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="8" />
                            <path d="m21 21-4.3-4.3" />
                        </svg>
                        <Input v-model="q" type="search" name="q" class="w-full pl-8" placeholder="Search roles or permissions..." aria-label="Search roles" />
                    </div>
                    <Button type="submit" size="sm">Search</Button>
                    <Button v-if="filters.q" type="button" variant="outline" size="sm" @click="resetFilters">Reset</Button>
                </form>
            </CardHeader>
            <Table class="min-w-[760px]">
                <TableHeader class="bg-muted/40 text-xs text-muted-foreground">
                    <TableRow class="border-b text-left">
                        <TableHead class="w-[200px] p-3 font-medium">Role</TableHead>
                        <TableHead class="p-3 font-medium">Permissions</TableHead>
                        <TableHead class="w-[100px] p-3 font-medium">Users</TableHead>
                        <TableHead class="w-[210px] p-3 font-medium">Actions</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow v-for="role in roles" :key="role.id" class="border-b transition-colors last:border-0 hover:bg-muted/30">
                        <TableCell class="whitespace-normal p-3">
                            <Link :href="`/settings/roles/${role.id}`" class="font-medium underline-offset-2 hover:underline">{{ role.name }}</Link>
                            <div v-if="role.is_protected" class="mt-1"><Badge variant="secondary">Built-in</Badge></div>
                        </TableCell>
                        <TableCell class="whitespace-normal p-3">
                            <div class="flex flex-wrap gap-1">
                                <Badge v-for="permission in role.permissions" :key="permission" variant="outline">{{ permission }}</Badge>
                                <span v-if="!role.permissions.length" class="text-xs text-muted-foreground">No permissions assigned</span>
                            </div>
                        </TableCell>
                        <TableCell class="whitespace-nowrap p-3 tabular-nums">{{ role.users_count }}</TableCell>
                        <TableCell class="whitespace-normal p-3">
                            <div class="flex flex-wrap gap-1">
                                <Button as-child variant="outline" size="sm">
                                    <Link :href="`/settings/roles/${role.id}`">View</Link>
                                </Button>
                                <Button as-child variant="outline" size="sm">
                                    <Link :href="`/settings/roles/${role.id}/edit`">Edit</Link>
                                </Button>
                                <Button type="button" variant="destructive" size="sm" :disabled="role.is_protected" :title="role.is_protected ? 'Built-in roles cannot be deleted' : undefined" @click="deleteRole(role)">Delete</Button>
                            </div>
                        </TableCell>
                    </TableRow>
                    <TableRow v-if="!roles.length">
                        <TableCell colspan="4" class="whitespace-normal p-8 text-center text-muted-foreground">No roles found.</TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </Card>
    </div>
</template>
