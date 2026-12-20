<script setup>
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
    permission: { type: Object, required: true },
    roles: { type: Array, default: () => [] },
})

const form = useForm({
    name: props.permission.name,
    roles: (props.permission.roles || []).map((role) => role.name),
})

const toggleRole = (name, checked) => {
    if (checked) {
        if (!form.roles.includes(name)) form.roles.push(name)
    } else {
        form.roles = form.roles.filter((role) => role !== name)
    }
}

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

        <form class="max-w-2xl" @submit.prevent="submit">
            <Card class="gap-0 overflow-hidden py-0">
                <CardHeader class="border-b px-4 py-3 md:px-5">
                    <CardTitle class="text-sm font-semibold">Permission Details</CardTitle>
                </CardHeader>
                <CardContent class="space-y-5 p-4 md:p-5">
                    <div class="space-y-1">
                        <Label for="permission-name">Permission Name</Label>
                        <Input id="permission-name" v-model="form.name" type="text" class="w-full" required />
                        <p v-if="form.errors.name" class="text-xs text-destructive">{{ form.errors.name }}</p>
                    </div>

                    <fieldset class="space-y-2">
                        <legend class="text-sm leading-none font-medium">Roles</legend>
                        <div class="grid gap-2 sm:grid-cols-2">
                            <div v-for="role in roles" :key="role.name" class="flex items-center gap-2 text-sm">
                                <Checkbox
                                    :id="`permission-role-${role.name}`"
                                    :model-value="form.roles.includes(role.name)"
                                    @update:model-value="(checked) => toggleRole(role.name, checked)"
                                />
                                <Label :for="`permission-role-${role.name}`" class="cursor-pointer text-sm font-normal">{{ role.name }}</Label>
                            </div>
                        </div>
                        <p v-if="form.errors.roles" class="text-xs text-destructive">{{ form.errors.roles }}</p>
                    </fieldset>
                </CardContent>
                <CardFooter class="justify-end gap-2 border-t bg-transparent px-4 py-3 md:px-5">
                    <Button as-child variant="outline">
                        <Link :href="`/settings/permissions/${permission.id}`">Cancel</Link>
                    </Button>
                    <Button type="submit" :disabled="form.processing">Save Changes</Button>
                </CardFooter>
            </Card>
        </form>
    </div>
</template>
