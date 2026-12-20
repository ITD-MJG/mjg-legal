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

defineProps({
    user: { type: Object, required: true },
})
</script>

<template>
    <Head :title="`User: ${user.nama_lengkap}`" />
    <div class="space-y-5">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="space-y-1">
                <div class="text-xs text-muted-foreground">
                    <Link href="/settings/users" class="underline-offset-2 hover:underline">Users</Link>
                    <span> / {{ user.nama_lengkap }}</span>
                </div>
                <h1 class="text-2xl font-semibold tracking-tight">{{ user.nama_lengkap }}</h1>
                <p class="text-sm text-muted-foreground">
                    Code: {{ user.kode_singkatan }} · {{ user.permissions_count }} permission(s) through assigned roles
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <Button as-child variant="outline">
                    <Link href="/settings/users">Back to Users</Link>
                </Button>
                <Button as-child>
                    <Link :href="`/settings/users/${user.uuid}/edit`">Edit User</Link>
                </Button>
            </div>
        </div>

        <Card class="gap-0 overflow-hidden py-0">
            <CardHeader class="border-b px-4 py-3 md:px-5">
                <CardTitle class="text-sm font-semibold">User Details</CardTitle>
                <CardDescription class="text-xs">Account profile and access configuration.</CardDescription>
            </CardHeader>
            <CardContent class="p-0">
                <dl class="grid gap-px bg-border sm:grid-cols-2 lg:grid-cols-3">
                    <div class="bg-background p-4">
                        <dt class="text-xs font-medium text-muted-foreground">Full Name</dt>
                        <dd class="mt-1 text-sm">{{ user.nama_lengkap }}</dd>
                    </div>
                    <div class="bg-background p-4">
                        <dt class="text-xs font-medium text-muted-foreground">Initial Code</dt>
                        <dd class="mt-1 text-sm">{{ user.kode_singkatan }}</dd>
                    </div>
                    <div class="bg-background p-4">
                        <dt class="text-xs font-medium text-muted-foreground">Email</dt>
                        <dd class="mt-1 text-sm">{{ user.email || '—' }}</dd>
                    </div>
                    <div class="bg-background p-4">
                        <dt class="text-xs font-medium text-muted-foreground">Default Department</dt>
                        <dd class="mt-1 text-sm">{{ user.departemen_default || '—' }}</dd>
                    </div>
                    <div class="bg-background p-4">
                        <dt class="text-xs font-medium text-muted-foreground">Allowed Departments</dt>
                        <dd class="mt-1 text-sm">{{ user.allowed_departments || '—' }}</dd>
                    </div>
                    <div class="bg-background p-4">
                        <dt class="text-xs font-medium text-muted-foreground">Status</dt>
                        <dd class="mt-1">
                            <Badge :variant="user.status === 'approved' ? 'secondary' : user.status === 'pending' ? 'outline' : 'destructive'">{{ user.status }}</Badge>
                        </dd>
                    </div>
                </dl>
            </CardContent>
        </Card>

        <Card class="gap-0 overflow-hidden py-0">
            <CardHeader class="border-b px-4 py-3 md:px-5">
                <CardTitle class="text-sm font-semibold">Assigned Roles</CardTitle>
                <CardDescription class="text-xs">Spatie roles attached to this account.</CardDescription>
            </CardHeader>
            <CardContent class="flex flex-wrap gap-1.5 p-4 md:p-5">
                <Badge v-for="role in user.roles" :key="role.id" as-child variant="secondary">
                    <Link :href="`/settings/roles/${role.id}`">{{ role.name }}</Link>
                </Badge>
                <span v-if="!user.roles.length" class="text-sm text-muted-foreground">No roles assigned.</span>
            </CardContent>
        </Card>

        <Card class="gap-0 overflow-hidden py-0">
            <CardHeader class="border-b px-4 py-3 md:px-5">
                <CardTitle class="text-sm font-semibold">Effective Permissions</CardTitle>
                <CardDescription class="text-xs">{{ user.permissions.length }} permission(s) granted through assigned roles.</CardDescription>
            </CardHeader>
            <CardContent class="flex flex-wrap gap-1.5 p-4 md:p-5">
                <Badge v-for="permission in user.permissions" :key="permission.id" as-child variant="outline">
                    <Link :href="`/settings/permissions/${permission.id}`">{{ permission.name }}</Link>
                </Badge>
                <span v-if="!user.permissions.length" class="text-sm text-muted-foreground">No permissions granted.</span>
            </CardContent>
        </Card>
    </div>
</template>
