<script setup>
import { computed } from 'vue'
import { Head, Link, useForm } from '@inertiajs/vue3'
import { Button } from '@/Components/ui/button'
import {
    Card,
    CardContent,
    CardFooter,
    CardHeader,
    CardTitle,
} from '@/Components/ui/card'
import { Checkbox } from '@/Components/ui/checkbox'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'

const props = defineProps({
    role: { type: Object, required: true },
    permissions: { type: Array, default: () => [] },
})

const isSuperadmin = computed(() => props.role.name === 'superadmin')
const form = useForm({
    name: props.role.name,
    permissions: [...(props.role.permissions || [])],
})

const togglePermission = (name, checked) => {
    if (checked) {
        if (!form.permissions.includes(name)) form.permissions.push(name)
    } else {
        form.permissions = form.permissions.filter((permission) => permission !== name)
    }
}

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

        <form class="max-w-2xl" @submit.prevent="submit">
            <Card class="gap-0 overflow-hidden py-0">
                <CardHeader class="border-b px-4 py-3 md:px-5">
                    <CardTitle class="text-sm font-semibold">Role Details</CardTitle>
                </CardHeader>
                <CardContent class="space-y-5 p-4 md:p-5">
                    <div class="space-y-1">
                        <Label for="role-name">Role Name</Label>
                        <Input id="role-name" v-model="form.name" type="text" class="w-full" :disabled="role.is_protected" required />
                        <p v-if="role.is_protected" class="text-xs text-muted-foreground">Built-in role names cannot be changed.</p>
                        <p v-if="form.errors.name" class="text-xs text-destructive">{{ form.errors.name }}</p>
                    </div>

                    <fieldset class="space-y-2">
                        <legend class="text-sm leading-none font-medium">Permissions</legend>
                        <p v-if="isSuperadmin" class="text-xs text-muted-foreground">Superadmin always has all permissions.</p>
                        <div class="grid gap-2 sm:grid-cols-2">
                            <div v-for="permission in permissions" :key="permission.name" class="flex items-center gap-2 text-sm">
                                <Checkbox
                                    :id="`role-permission-${permission.name}`"
                                    :model-value="form.permissions.includes(permission.name)"
                                    :disabled="isSuperadmin"
                                    @update:model-value="(checked) => togglePermission(permission.name, checked)"
                                />
                                <Label :for="`role-permission-${permission.name}`" :class="isSuperadmin ? 'text-sm font-normal text-muted-foreground' : 'cursor-pointer text-sm font-normal'">{{ permission.name }}</Label>
                            </div>
                        </div>
                        <p v-if="form.errors.permissions" class="text-xs text-destructive">{{ form.errors.permissions }}</p>
                    </fieldset>
                </CardContent>
                <CardFooter class="justify-end gap-2 border-t bg-transparent px-4 py-3 md:px-5">
                    <Button as-child variant="outline">
                        <Link :href="`/settings/roles/${role.id}`">Cancel</Link>
                    </Button>
                    <Button type="submit" :disabled="form.processing">Save Changes</Button>
                </CardFooter>
            </Card>
        </form>
    </div>
</template>
