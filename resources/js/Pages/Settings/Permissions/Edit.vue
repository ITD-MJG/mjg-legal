<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3'

const props = defineProps({
    permission: { type: Object, required: true },
    roles: { type: Array, default: () => [] },
})

const form = useForm({
    name: props.permission.name,
    roles: (props.permission.roles || []).map((role) => role.name),
})

const submit = () => form.put(`/settings/permissions/${props.permission.id}`)
</script>

<template>
    <Head :title="`Edit Permission: ${permission.name}`" />
    <div class="space-y-5">
        <div class="space-y-1">
            <div class="text-xs text-muted-foreground">
                <Link href="/settings/permissions" class="underline-offset-2 hover:underline">Permissions</Link>
                <span> / </span>
                <Link :href="`/settings/permissions/${permission.id}`" class="underline-offset-2 hover:underline">{{ permission.name }}</Link>
                <span> / Edit</span>
            </div>
            <h1 class="text-2xl font-semibold tracking-tight">Edit Permission</h1>
            <p class="text-sm text-muted-foreground">Update permission details and role assignments.</p>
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
                <Link :href="`/settings/permissions/${permission.id}`" class="btn" data-variant="outline">Cancel</Link>
                <button type="submit" class="btn" :disabled="form.processing">Save Changes</button>
            </div>
        </form>
    </div>
</template>
