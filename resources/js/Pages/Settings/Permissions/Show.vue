<script setup>
import { Head, Link } from '@inertiajs/vue3'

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
                <Link href="/settings/permissions" class="btn" data-variant="outline">Back to Permissions</Link>
                <Link :href="`/settings/permissions/${permission.id}/edit`" class="btn">Edit Permission</Link>
            </div>
        </div>

        <section class="card gap-0 overflow-hidden py-0">
            <div class="border-b px-4 py-3 md:px-5">
                <h2 class="text-sm font-semibold">Roles with this permission</h2>
                <p class="text-xs text-muted-foreground">Roles that currently grant this permission.</p>
            </div>
            <div class="flex flex-wrap gap-1.5 p-4 md:p-5">
                <Link v-for="role in permission.roles" :key="role.id" :href="`/settings/roles/${role.id}`" class="badge" data-variant="secondary">{{ role.name }}</Link>
                <span v-if="!permission.roles.length" class="text-sm text-muted-foreground">No roles assigned.</span>
            </div>
        </section>

        <section class="card gap-0 overflow-hidden py-0">
            <div class="border-b px-4 py-3 md:px-5">
                <h2 class="text-sm font-semibold">Users with this permission</h2>
                <p class="text-xs text-muted-foreground">{{ (permission.users || []).length }} user(s) through assigned roles.</p>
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
                        <tr v-for="user in permission.users || []" :key="user.id" class="border-b last:border-0">
                            <td class="p-3"><Link :href="`/settings/users/${user.id}`" class="underline-offset-2 hover:underline">{{ user.nama_lengkap }}</Link></td>
                            <td class="p-3">{{ user.kode_singkatan }}</td>
                            <td class="p-3">{{ user.email || '—' }}</td>
                            <td class="p-3"><span class="badge" data-variant="outline">{{ user.role }}</span></td>
                        </tr>
                        <tr v-if="!(permission.users || []).length">
                            <td colspan="4" class="p-8 text-center text-muted-foreground">No users have this permission.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</template>
