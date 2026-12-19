<script setup>
import { computed } from 'vue'
import { Head, Link, useForm } from '@inertiajs/vue3'

const props = defineProps({
    role: { type: Object, required: true },
    permissions: { type: Array, default: () => [] },
})

const isSuperadmin = computed(() => props.role.name === 'superadmin')
const form = useForm({
    name: props.role.name,
    permissions: [...(props.role.permissions || [])],
})

const submit = () => form.put(`/settings/roles/${props.role.id}`)
</script>

<template>
    <Head :title="`Edit Role: ${role.name}`" />
    <div class="space-y-5">
        <div class="space-y-1">
            <div class="text-xs text-muted-foreground">
                <Link href="/settings/roles" class="underline-offset-2 hover:underline">Roles</Link>
                <span> / </span>
                <Link :href="`/settings/roles/${role.id}`" class="underline-offset-2 hover:underline">{{ role.name }}</Link>
                <span> / Edit</span>
            </div>
            <h1 class="text-2xl font-semibold tracking-tight">Edit Role</h1>
            <p class="text-sm text-muted-foreground">Update role details and permission assignments.</p>
        </div>

        <form class="card max-w-2xl gap-0 py-0" @submit.prevent="submit">
            <div class="border-b px-4 py-3 md:px-5">
                <h2 class="text-sm font-semibold">Role Details</h2>
            </div>
            <div class="space-y-5 p-4 md:p-5">
                <div class="space-y-1">
                    <label class="label" for="role-name">Role Name</label>
                    <input id="role-name" v-model="form.name" type="text" class="input w-full" :disabled="role.is_protected" required />
                    <p v-if="role.is_protected" class="text-xs text-muted-foreground">Built-in role names cannot be changed.</p>
                    <p v-if="form.errors.name" class="text-xs text-destructive">{{ form.errors.name }}</p>
                </div>

                <fieldset class="space-y-2">
                    <legend class="label">Permissions</legend>
                    <p v-if="isSuperadmin" class="text-xs text-muted-foreground">Superadmin always has all permissions.</p>
                    <div class="grid gap-2 sm:grid-cols-2">
                        <label v-for="permission in permissions" :key="permission.name" class="flex items-center gap-2 text-sm">
                            <input v-model="form.permissions" type="checkbox" class="input" :value="permission.name" :disabled="isSuperadmin" />
                            <span>{{ permission.name }}</span>
                        </label>
                    </div>
                    <p v-if="form.errors.permissions" class="text-xs text-destructive">{{ form.errors.permissions }}</p>
                </fieldset>
            </div>
            <div class="flex justify-end gap-2 border-t px-4 py-3 md:px-5">
                <Link :href="`/settings/roles/${role.id}`" class="btn" data-variant="outline">Cancel</Link>
                <button type="submit" class="btn" :disabled="form.processing">Save Changes</button>
            </div>
        </form>
    </div>
</template>
