<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3'

const props = defineProps({
    roles: { type: Array, default: () => [] },
    statuses: { type: Array, default: () => [] },
})

const defaultRole = props.roles.some((role) => role.name === 'user')
    ? 'user'
    : (props.roles[0]?.name || '')

const form = useForm({
    nama_lengkap: '',
    kode_singkatan: '',
    email: '',
    password: '',
    password_confirm: '',
    role: defaultRole,
    departemen_default: 'ALL',
    allowed_departments: '',
    status: 'approved',
})

const submit = () => form.post('/settings/users')
</script>

<template>
    <Head title="Create User" />
    <div class="space-y-5">
        <div class="space-y-1">
            <div class="text-xs text-muted-foreground">
                <Link href="/settings/users" class="underline-offset-2 hover:underline">Users</Link>
                <span> / Create</span>
            </div>
            <h1 class="text-2xl font-semibold tracking-tight">Create User</h1>
            <p class="text-sm text-muted-foreground">Add a user account and assign a role.</p>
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
                        <input id="user-code" v-model="form.kode_singkatan" type="text" class="input w-full" maxlength="10" required />
                        <p v-if="form.errors.kode_singkatan" class="text-xs text-destructive">{{ form.errors.kode_singkatan }}</p>
                    </div>
                    <div class="space-y-1">
                        <label class="label" for="user-email">Email</label>
                        <input id="user-email" v-model="form.email" type="email" class="input w-full" />
                        <p v-if="form.errors.email" class="text-xs text-destructive">{{ form.errors.email }}</p>
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-1">
                        <label class="label" for="user-password">Password</label>
                        <input id="user-password" v-model="form.password" type="password" class="input w-full" required />
                        <p v-if="form.errors.password" class="text-xs text-destructive">{{ form.errors.password }}</p>
                    </div>
                    <div class="space-y-1">
                        <label class="label" for="user-password-confirm">Confirm Password</label>
                        <input id="user-password-confirm" v-model="form.password_confirm" type="password" class="input w-full" required />
                        <p v-if="form.errors.password_confirm" class="text-xs text-destructive">{{ form.errors.password_confirm }}</p>
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-1">
                        <label class="label" for="user-role">Role</label>
                        <select id="user-role" v-model="form.role" class="input w-full" required>
                            <option value="" disabled>Select a role</option>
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
                <Link href="/settings/users" class="btn" data-variant="outline">Cancel</Link>
                <button type="submit" class="btn" :disabled="form.processing">Create User</button>
            </div>
        </form>
    </div>
</template>
