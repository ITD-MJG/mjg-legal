<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3'

defineProps({
    permissions: { type: Array, default: () => [] },
})

const form = useForm({
    name: '',
    permissions: [],
})

const submit = () => form.post('/settings/roles')
</script>

<template>
    <Head title="Create Role" />
    <div class="space-y-5">
        <div class="space-y-1">
            <div class="text-xs text-muted-foreground">
                <Link href="/settings/roles" class="underline-offset-2 hover:underline">Roles</Link>
                <span> / Create</span>
            </div>
            <h1 class="text-2xl font-semibold tracking-tight">Create Role</h1>
            <p class="text-sm text-muted-foreground">Define a role and choose the permissions it grants.</p>
        </div>

        <form class="card max-w-2xl gap-0 py-0" @submit.prevent="submit">
            <div class="border-b px-4 py-3 md:px-5">
                <h2 class="text-sm font-semibold">Role Details</h2>
            </div>
            <div class="space-y-5 p-4 md:p-5">
                <div class="space-y-1">
                    <label class="label" for="role-name">Role Name</label>
                    <input id="role-name" v-model="form.name" type="text" class="input w-full" required />
                    <p v-if="form.errors.name" class="text-xs text-destructive">{{ form.errors.name }}</p>
                </div>

                <fieldset class="space-y-2">
                    <legend class="label">Permissions</legend>
                    <div class="grid gap-2 sm:grid-cols-2">
                        <label v-for="permission in permissions" :key="permission.name" class="flex items-center gap-2 text-sm">
                            <input v-model="form.permissions" type="checkbox" class="input" :value="permission.name" />
                            <span>{{ permission.name }}</span>
                        </label>
                    </div>
                    <p v-if="form.errors.permissions" class="text-xs text-destructive">{{ form.errors.permissions }}</p>
                </fieldset>
            </div>
            <div class="flex justify-end gap-2 border-t px-4 py-3 md:px-5">
                <Link href="/settings/roles" class="btn" data-variant="outline">Cancel</Link>
                <button type="submit" class="btn" :disabled="form.processing">Create Role</button>
            </div>
        </form>
    </div>
</template>
