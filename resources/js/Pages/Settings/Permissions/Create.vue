<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3'

defineProps({
    roles: { type: Array, default: () => [] },
})

const form = useForm({
    name: '',
    roles: [],
})

const submit = () => form.post('/settings/permissions')
</script>

<template>
    <Head title="Create Permission" />
    <div class="space-y-5">
        <div class="space-y-1">
            <div class="text-xs text-muted-foreground">
                <Link href="/settings/permissions" class="underline-offset-2 hover:underline">Permissions</Link>
                <span> / Create</span>
            </div>
            <h1 class="text-2xl font-semibold tracking-tight">Create Permission</h1>
            <p class="text-sm text-muted-foreground">Define a permission and choose which roles receive it.</p>
        </div>

        <form class="card max-w-2xl gap-0 py-0" @submit.prevent="submit">
            <div class="border-b px-4 py-3 md:px-5">
                <h2 class="text-sm font-semibold">Permission Details</h2>
            </div>
            <div class="space-y-5 p-4 md:p-5">
                <div class="space-y-1">
                    <label class="label" for="permission-name">Permission Name</label>
                    <input id="permission-name" v-model="form.name" type="text" class="input w-full" required />
                    <p v-if="form.errors.name" class="text-xs text-destructive">{{ form.errors.name }}</p>
                </div>

                <fieldset class="space-y-2">
                    <legend class="label">Roles</legend>
                    <div class="grid gap-2 sm:grid-cols-2">
                        <label v-for="role in roles" :key="role.name" class="flex items-center gap-2 text-sm">
                            <input v-model="form.roles" type="checkbox" class="input" :value="role.name" />
                            <span>{{ role.name }}</span>
                        </label>
                    </div>
                    <p v-if="form.errors.roles" class="text-xs text-destructive">{{ form.errors.roles }}</p>
                </fieldset>
            </div>
            <div class="flex justify-end gap-2 border-t px-4 py-3 md:px-5">
                <Link href="/settings/permissions" class="btn" data-variant="outline">Cancel</Link>
                <button type="submit" class="btn" :disabled="form.processing">Create Permission</button>
            </div>
        </form>
    </div>
</template>
