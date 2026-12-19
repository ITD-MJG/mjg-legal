<script setup>
import { Head, Link } from '@inertiajs/vue3'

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
                <Link href="/settings/roles" class="btn" data-variant="outline">Back to Roles</Link>
                <Link :href="`/settings/roles/${role.id}/edit`" class="btn">Edit Role</Link>
            </div>
        </div>

        <section class="card gap-0 overflow-hidden py-0">
            <div class="border-b px-4 py-3 md:px-5">
                <h2 class="text-sm font-semibold">Permissions</h2>
                <p class="text-xs text-muted-foreground">Permissions currently granted by this role.</p>
            </div>
            <div class="flex flex-wrap gap-1.5 p-4 md:p-5">
                <span v-for="permission in role.permissions" :key="permission" class="badge" data-variant="secondary">{{ permission }}</span>
                <span v-if="!role.permissions.length" class="text-sm text-muted-foreground">No permissions assigned.</span>
            </div>
        </section>

        <section class="card gap-0 overflow-hidden py-0">
            <div class="border-b px-4 py-3 md:px-5">
                <h2 class="text-sm font-semibold">Users with this role</h2>
                <p class="text-xs text-muted-foreground">{{ role.users.length }} user(s) assigned.</p>
            </div>
            <div class="overflow-x-auto px-0">
                <table class="table w-full min-w-[560px] text-sm">
                    <thead class="bg-muted/40 text-xs text-muted-foreground">
                        <tr class="border-b text-left">
                            <th class="p-3 font-medium">Name</th>
                            <th class="p-3 font-medium">Code</th>
                            <th class="p-3 font-medium">Email</th>
                            <th class="p-3 font-medium">Role</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="user in role.users" :key="user.id" class="border-b last:border-0">
                            <td class="p-3"><Link :href="`/settings/users/${user.id}`" class="underline-offset-2 hover:underline">{{ user.nama_lengkap }}</Link></td>
                            <td class="p-3">{{ user.kode_singkatan }}</td>
                            <td class="p-3">{{ user.email || '—' }}</td>
                            <td class="p-3"><span class="badge" data-variant="outline">{{ user.role }}</span></td>
                        </tr>
                        <tr v-if="!role.users.length">
                            <td colspan="4" class="p-8 text-center text-muted-foreground">No users assigned to this role.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</template>
