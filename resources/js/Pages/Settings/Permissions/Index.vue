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
            <Button as-child>
                <Link href="/settings/permissions/create">+ Add Permission</Link>
            </Button>
        </div>

        <Card class="gap-0 overflow-hidden py-0" aria-labelledby="permissions-overview-heading">
            <CardHeader class="border-b px-4 py-4 md:px-5">
                <CardTitle id="permissions-overview-heading" class="text-sm font-semibold">Overview</CardTitle>
                <CardDescription class="text-xs">Permission assignment coverage across roles.</CardDescription>
            </CardHeader>
            <CardContent class="grid grid-cols-2 gap-px bg-border p-0 md:grid-cols-4">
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
            </CardContent>
        </Card>

        <Card class="gap-0 overflow-hidden py-0">
            <CardHeader class="flex flex-wrap items-center justify-between gap-3 border-b px-4 py-3 md:px-5">
                <div>
                    <CardTitle class="text-sm font-semibold">Permission List</CardTitle>
                    <CardDescription class="text-xs">{{ permissions.length }} permission(s)</CardDescription>
                </div>
                <form class="flex w-full flex-wrap items-center gap-2 sm:w-auto" role="search" @submit.prevent="applyFilters">
                    <div class="relative w-full sm:w-72">
                        <svg class="pointer-events-none absolute left-2.5 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="8" />
                            <path d="m21 21-4.3-4.3" />
                        </svg>
                        <Input v-model="q" type="search" name="q" class="w-full pl-8" placeholder="Search permissions or roles..." aria-label="Search permissions" />
                    </div>
                    <Button type="submit" size="sm">Search</Button>
                    <Button v-if="filters.q" type="button" variant="outline" size="sm" @click="resetFilters">Reset</Button>
                </form>
            </CardHeader>
            <Table class="min-w-[760px]">
                <TableHeader class="bg-muted/40 text-xs text-muted-foreground">
                    <TableRow class="border-b text-left">
                        <TableHead class="w-[240px] p-3 font-medium">Permission</TableHead>
                        <TableHead class="p-3 font-medium">Roles</TableHead>
                        <TableHead class="w-[210px] p-3 font-medium">Actions</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow v-for="permission in permissions" :key="permission.id" class="border-b transition-colors last:border-0 hover:bg-muted/30">
                        <TableCell class="whitespace-normal p-3">
                            <Link :href="`/settings/permissions/${permission.id}`" class="font-medium underline-offset-2 hover:underline">{{ permission.name }}</Link>
                        </TableCell>
                        <TableCell class="whitespace-normal p-3">
                            <div class="flex flex-wrap gap-1">
                                <Badge v-for="role in permission.roles" :key="role.id" variant="outline">{{ role.name }}</Badge>
                                <span v-if="!permission.roles.length" class="text-xs text-muted-foreground">No roles assigned</span>
                            </div>
                        </TableCell>
                        <TableCell class="whitespace-normal p-3">
                            <div class="flex flex-wrap gap-1">
                                <Button as-child variant="outline" size="sm">
                                    <Link :href="`/settings/permissions/${permission.id}`">View</Link>
                                </Button>
                                <Button as-child variant="outline" size="sm">
                                    <Link :href="`/settings/permissions/${permission.id}/edit`">Edit</Link>
                                </Button>
                                <Button type="button" variant="destructive" size="sm" :disabled="permission.roles_count > 0" :title="permission.roles_count > 0 ? 'Permission is still assigned to a role' : undefined" @click="deletePermission(permission)">Delete</Button>
                            </div>
                        </TableCell>
                    </TableRow>
                    <TableRow v-if="!permissions.length">
                        <TableCell colspan="3" class="whitespace-normal p-8 text-center text-muted-foreground">No permissions found.</TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </Card>
    </div>
</template>
