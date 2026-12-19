<script setup>
import { Head, Link } from '@inertiajs/vue3'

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
                <Link href="/settings/users" class="btn" data-variant="outline">Back to Users</Link>
                <Link :href="`/settings/users/${user.id}/edit`" class="btn">Edit User</Link>
            </div>
        </div>

        <section class="card gap-0 overflow-hidden py-0">
            <div class="border-b px-4 py-3 md:px-5">
                <h2 class="text-sm font-semibold">User Details</h2>
                <p class="text-xs text-muted-foreground">Account profile and access configuration.</p>
            </div>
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
                        <span class="badge" :data-variant="user.status === 'approved' ? 'secondary' : user.status === 'pending' ? 'outline' : 'destructive'">{{ user.status }}</span>
                    </dd>
                </div>
            </dl>
        </section>

        <section class="card gap-0 overflow-hidden py-0">
            <div class="border-b px-4 py-3 md:px-5">
                <h2 class="text-sm font-semibold">Assigned Roles</h2>
                <p class="text-xs text-muted-foreground">Spatie roles attached to this account.</p>
            </div>
            <div class="flex flex-wrap gap-1.5 p-4 md:p-5">
                <Link v-for="role in user.roles" :key="role.id" :href="`/settings/roles/${role.id}`" class="badge" data-variant="secondary">{{ role.name }}</Link>
                <span v-if="!user.roles.length" class="text-sm text-muted-foreground">No roles assigned.</span>
            </div>
        </section>

        <section class="card gap-0 overflow-hidden py-0">
            <div class="border-b px-4 py-3 md:px-5">
                <h2 class="text-sm font-semibold">Effective Permissions</h2>
                <p class="text-xs text-muted-foreground">{{ user.permissions.length }} permission(s) granted through assigned roles.</p>
            </div>
            <div class="flex flex-wrap gap-1.5 p-4 md:p-5">
                <Link v-for="permission in user.permissions" :key="permission.id" :href="`/settings/permissions/${permission.id}`" class="badge" data-variant="outline">{{ permission.name }}</Link>
                <span v-if="!user.permissions.length" class="text-sm text-muted-foreground">No permissions granted.</span>
            </div>
        </section>
    </div>
</template>
