<script setup>
import { computed } from 'vue'
import { Head, Link, useForm } from '@inertiajs/vue3'

const props = defineProps({
    user: { type: Object, required: true },
    roles: { type: Array, default: () => [] },
    statuses: { type: Array, default: () => [] },
})

const currentRole = computed(() => {
    const assigned = props.user.roles?.[0]?.name
    if (assigned) return assigned
    return props.roles.some((role) => role.name === 'user') ? 'user' : (props.roles[0]?.name || '')
})

const form = useForm({
    nama_lengkap: props.user.nama_lengkap || '',
    email: props.user.email || '',
    password: '',
    password_confirm: '',
    role: currentRole.value,
    departemen_default: props.user.departemen_default || 'ALL',
    allowed_departments: props.user.allowed_departments || '',
    status: props.user.status || 'approved',
})

const submit = () => form.put(`/settings/users/${props.user.id}`)
</script>

<template>
    <Head :title="`Edit User: ${user.nama_lengkap}`" />
    <div class="space-y-5">
        <div class="space-y-1">
            <div class="text-xs text-muted-foreground">
                <Link href="/settings/users" class="underline-offset-2 hover:underline">Users</Link>
                <span> / </span>
                <Link :href="`/settings/users/${user.id}`" class="underline-offset-2 hover:underline">{{ user.nama_lengkap }}</Link>
                <span> / Edit</span>
            </div>
            <h1 class="text-2xl font-semibold tracking-tight">Edit User</h1>
            <p class="text-sm text-muted-foreground">Update user details, status, and role assignment.</p>
        </div>

        <form class="card max-w-2xl gap-0 py-0" @submit.prevent="submit">
            <div class="border-b px-4 py-3 md:px-5">
                <h2 class="text-sm font-semibold">User Details</h2>
            </div>
            <div class="space-y-5 p-4 md:p-5">
                <div class="space-y-1">
                    <label class="label" for="user-name">Full Name</label>
                    <input id="user-name" v-model="form.nama_lengkap" type="text" class="input w-full" required />
                    <p v-if="form.errors.nama_lengkap" class="text-xs text-destructive">{{ form.errors.nama_lengkap }}</p>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-1">
                        <label class="label" for="user-code">Initial Code</label>
                        <input id="user-code" :value="user.kode_singkatan" type="text" class="input w-full" disabled />
                        <p class="text-xs text-muted-foreground">Initial code cannot be changed.</p>
                    </div>
                    <div class="space-y-1">
                        <label class="label" for="user-email">Email</label>
                        <input id="user-email" v-model="form.email" type="email" class="input w-full" />
                        <p v-if="form.errors.email" class="text-xs text-destructive">{{ form.errors.email }}</p>
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-1">
                        <label class="label" for="user-password">New Password</label>
                        <input id="user-password" v-model="form.password" type="password" class="input w-full" placeholder="Leave blank to keep current password" />
                        <p v-if="form.errors.password" class="text-xs text-destructive">{{ form.errors.password }}</p>
                    </div>
                    <div class="space-y-1">
                        <label class="label" for="user-password-confirm">Confirm New Password</label>
                        <input id="user-password-confirm" v-model="form.password_confirm" type="password" class="input w-full" />
                        <p v-if="form.errors.password_confirm" class="text-xs text-destructive">{{ form.errors.password_confirm }}</p>
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-1">
                        <label class="label" for="user-role">Role</label>
                        <select id="user-role" v-model="form.role" class="input w-full" required>
                            <option v-for="roleOption in roles" :key="roleOption.name" :value="roleOption.name">{{ roleOption.name }}</option>
                        </select>
                        <p v-if="form.errors.role" class="text-xs text-destructive">{{ form.errors.role }}</p>
                    </div>
                    <div class="space-y-1">
                        <label class="label" for="user-status">Status</label>
                        <select id="user-status" v-model="form.status" class="input w-full" required>
                            <option v-for="statusOption in statuses" :key="statusOption" :value="statusOption">{{ statusOption }}</option>
                        </select>
                        <p v-if="form.errors.status" class="text-xs text-destructive">{{ form.errors.status }}</p>
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-1">
                        <label class="label" for="user-default-dept">Default Department</label>
                        <input id="user-default-dept" v-model="form.departemen_default" type="text" class="input w-full" placeholder="ALL" required />
                        <p v-if="form.errors.departemen_default" class="text-xs text-destructive">{{ form.errors.departemen_default }}</p>
                    </div>
                    <div class="space-y-1">
                        <label class="label" for="user-allowed-depts">Allowed Departments</label>
                        <input id="user-allowed-depts" v-model="form.allowed_departments" type="text" class="input w-full" placeholder="Optional, comma-separated codes" />
                        <p v-if="form.errors.allowed_departments" class="text-xs text-destructive">{{ form.errors.allowed_departments }}</p>
                    </div>
                </div>
            </div>
            <div class="flex justify-end gap-2 border-t px-4 py-3 md:px-5">
                <Link :href="`/settings/users/${user.id}`" class="btn" data-variant="outline">Cancel</Link>
                <button type="submit" class="btn" :disabled="form.processing">Save Changes</button>
            </div>
        </form>
    </div>
</template>
