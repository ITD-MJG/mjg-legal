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

defineProps({
    permissions: { type: Array, default: () => [] },
})

const form = useForm({
    name: '',
    permissions: [],
})

const togglePermission = (name, checked) => {
    if (checked) {
        if (!form.permissions.includes(name)) form.permissions.push(name)
    } else {
        form.permissions = form.permissions.filter((permission) => permission !== name)
    }
}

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

        <form class="max-w-2xl" @submit.prevent="submit">
            <Card class="gap-0 overflow-hidden py-0">
                <CardHeader class="border-b px-4 py-3 md:px-5">
                    <CardTitle class="text-sm font-semibold">Role Details</CardTitle>
                </CardHeader>
                <CardContent class="space-y-5 p-4 md:p-5">
                    <div class="space-y-1">
                        <Label for="role-name">Role Name</Label>
                        <Input id="role-name" v-model="form.name" type="text" class="w-full" required />
                        <p v-if="form.errors.name" class="text-xs text-destructive">{{ form.errors.name }}</p>
                    </div>

                    <fieldset class="space-y-2">
                        <legend class="text-sm leading-none font-medium">Permissions</legend>
                        <div class="grid gap-2 sm:grid-cols-2">
                            <div v-for="permission in permissions" :key="permission.name" class="flex items-center gap-2 text-sm">
                                <Checkbox
                                    :id="`role-permission-${permission.name}`"
                                    :model-value="form.permissions.includes(permission.name)"
                                    @update:model-value="(checked) => togglePermission(permission.name, checked)"
                                />
                                <Label :for="`role-permission-${permission.name}`" class="cursor-pointer text-sm font-normal">{{ permission.name }}</Label>
                            </div>
                        </div>
                        <p v-if="form.errors.permissions" class="text-xs text-destructive">{{ form.errors.permissions }}</p>
                    </fieldset>
                </CardContent>
                <CardFooter class="justify-end gap-2 border-t bg-transparent px-4 py-3 md:px-5">
                    <Button as-child variant="outline">
                        <Link href="/settings/roles">Cancel</Link>
                    </Button>
                    <Button type="submit" :disabled="form.processing">Create Role</Button>
                </CardFooter>
            </Card>
        </form>
    </div>
</template>
