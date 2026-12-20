<script setup>
import { Head, Link } from '@inertiajs/vue3'
import { Badge } from '@/Components/ui/badge'
import { Button } from '@/Components/ui/button'
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/Components/ui/card'
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/Components/ui/table'

defineProps({
    role: { type: Object, required: true },
    availablePermissions: { type: Array, default: () => [] },
})
</script>

<template>
    <Head :title="`Role: ${role.name}`" />
    <div class="space-y-5">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="space-y-1">
                <div class="text-xs text-muted-foreground">
                    <Link href="/settings/roles" class="underline-offset-2 hover:underline">Roles</Link>
                    <span> / {{ role.name }}</span>
                </div>
                <h1 class="text-2xl font-semibold tracking-tight">{{ role.name }}</h1>
                <p class="text-sm text-muted-foreground">
                    Guard: {{ role.guard_name }} · {{ role.permissions.length }} permission(s) · {{ role.users_count }} user(s)
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <Button as-child variant="outline">
                    <Link href="/settings/roles">Back to Roles</Link>
                </Button>
                <Button as-child>
                    <Link :href="`/settings/roles/${role.id}/edit`">Edit Role</Link>
                </Button>
            </div>
        </div>

        <Card class="gap-0 overflow-hidden py-0">
            <CardHeader class="border-b px-4 py-3 md:px-5">
                <CardTitle class="text-sm font-semibold">Permissions</CardTitle>
                <CardDescription class="text-xs">Permissions currently granted by this role.</CardDescription>
            </CardHeader>
            <CardContent class="flex flex-wrap gap-1.5 p-4 md:p-5">
                <Badge v-for="permission in role.permissions" :key="permission" variant="secondary">{{ permission }}</Badge>
                <span v-if="!role.permissions.length" class="text-sm text-muted-foreground">No permissions assigned.</span>
            </CardContent>
        </Card>

        <Card class="gap-0 overflow-hidden py-0">
            <CardHeader class="border-b px-4 py-3 md:px-5">
                <CardTitle class="text-sm font-semibold">Users with this role</CardTitle>
                <CardDescription class="text-xs">{{ role.users.length }} user(s) assigned.</CardDescription>
            </CardHeader>
            <Table class="min-w-[560px]">
                <TableHeader class="bg-muted/40 text-xs text-muted-foreground">
                    <TableRow class="border-b text-left">
                        <TableHead class="p-3 font-medium">Name</TableHead>
                        <TableHead class="p-3 font-medium">Code</TableHead>
                        <TableHead class="p-3 font-medium">Email</TableHead>
                        <TableHead class="p-3 font-medium">Role</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow v-for="user in role.users" :key="user.id" class="border-b transition-colors last:border-0 hover:bg-muted/30">
                        <TableCell class="whitespace-normal p-3"><Link :href="`/settings/users/${user.uuid}`" class="underline-offset-2 hover:underline">{{ user.nama_lengkap }}</Link></TableCell>
                        <TableCell class="whitespace-nowrap p-3">{{ user.kode_singkatan }}</TableCell>
                        <TableCell class="whitespace-normal p-3">{{ user.email || '—' }}</TableCell>
                        <TableCell class="whitespace-normal p-3"><Badge variant="outline">{{ user.role }}</Badge></TableCell>
                    </TableRow>
                    <TableRow v-if="!role.users.length">
                        <TableCell colspan="4" class="whitespace-normal p-8 text-center text-muted-foreground">No users assigned to this role.</TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </Card>
    </div>
</template>
