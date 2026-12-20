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
    permission: { type: Object, required: true },
})
</script>

<template>
    <Head :title="`Permission: ${permission.name}`" />
    <div class="space-y-5">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="space-y-1">
                <div class="text-xs text-muted-foreground">
                    <Link href="/settings/permissions" class="underline-offset-2 hover:underline">Permissions</Link>
                    <span> / {{ permission.name }}</span>
                </div>
                <h1 class="text-2xl font-semibold tracking-tight">{{ permission.name }}</h1>
                <p class="text-sm text-muted-foreground">Guard: {{ permission.guard_name }} · {{ permission.roles_count }} role(s)</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <Button as-child variant="outline">
                    <Link href="/settings/permissions">Back to Permissions</Link>
                </Button>
                <Button as-child>
                    <Link :href="`/settings/permissions/${permission.id}/edit`">Edit Permission</Link>
                </Button>
            </div>
        </div>

        <Card class="gap-0 overflow-hidden py-0">
            <CardHeader class="border-b px-4 py-3 md:px-5">
                <CardTitle class="text-sm font-semibold">Roles with this permission</CardTitle>
                <CardDescription class="text-xs">Roles that currently grant this permission.</CardDescription>
            </CardHeader>
            <CardContent class="flex flex-wrap gap-1.5 p-4 md:p-5">
                <Badge v-for="role in permission.roles" :key="role.id" as-child variant="secondary">
                    <Link :href="`/settings/roles/${role.id}`">{{ role.name }}</Link>
                </Badge>
                <span v-if="!permission.roles.length" class="text-sm text-muted-foreground">No roles assigned.</span>
            </CardContent>
        </Card>

        <Card class="gap-0 overflow-hidden py-0">
            <CardHeader class="border-b px-4 py-3 md:px-5">
                <CardTitle class="text-sm font-semibold">Users with this permission</CardTitle>
                <CardDescription class="text-xs">{{ (permission.users || []).length }} user(s) through assigned roles.</CardDescription>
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
                    <TableRow v-for="user in permission.users || []" :key="user.id" class="border-b transition-colors last:border-0 hover:bg-muted/30">
                        <TableCell class="whitespace-normal p-3"><Link :href="`/settings/users/${user.uuid}`" class="underline-offset-2 hover:underline">{{ user.nama_lengkap }}</Link></TableCell>
                        <TableCell class="whitespace-nowrap p-3">{{ user.kode_singkatan }}</TableCell>
                        <TableCell class="whitespace-normal p-3">{{ user.email || '—' }}</TableCell>
                        <TableCell class="whitespace-normal p-3"><Badge variant="outline">{{ user.role }}</Badge></TableCell>
                    </TableRow>
                    <TableRow v-if="!(permission.users || []).length">
                        <TableCell colspan="4" class="whitespace-normal p-8 text-center text-muted-foreground">No users have this permission.</TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </Card>
    </div>
</template>
