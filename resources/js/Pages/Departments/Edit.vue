<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3'
import { Button } from '@/Components/ui/button'
import { Card, CardContent, CardFooter, CardHeader, CardTitle } from '@/Components/ui/card'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import { NativeSelect, NativeSelectOption } from '@/Components/ui/native-select'

const props = defineProps({
    department: { type: Object, required: true },
    companies: { type: Array, default: () => [] },
})

const form = useForm({
    company_id: props.department.company_id ? String(props.department.company_id) : '',
    nama_dept: props.department.nama_dept || '',
    deskripsi: props.department.deskripsi || '',
})

const submit = () => form.put(`/departments/${props.department.uuid}`)
</script>

<template>
    <Head :title="`Edit Department ${department.kode_dept}`" />
    <div class="space-y-5">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="space-y-1">
                <h1 class="text-2xl font-semibold tracking-tight">Edit Department</h1>
                <p class="text-sm text-muted-foreground">Update department information for {{ department.kode_dept }}.</p>
            </div>
            <Button as-child variant="outline">
                <Link href="/departments">Back to Departments</Link>
            </Button>
        </div>

        <form class="max-w-2xl" @submit.prevent="submit">
            <Card class="gap-0 py-0">
                <CardHeader class="border-b px-4 py-3 md:px-5">
                    <CardTitle class="text-sm font-semibold">Department details</CardTitle>
                </CardHeader>
                <CardContent class="space-y-4 p-4 md:p-5">
                    <div class="space-y-1">
                        <Label for="company_id">Company</Label>
                        <NativeSelect id="company_id" v-model="form.company_id" class="w-full">
                            <NativeSelectOption value="">No company</NativeSelectOption>
                            <NativeSelectOption v-for="company in companies" :key="company.id" :value="String(company.id)">
                                {{ company.kode_company }} — {{ company.nama_company }}
                            </NativeSelectOption>
                        </NativeSelect>
                        <p v-if="form.errors.company_id" class="text-xs text-destructive">{{ form.errors.company_id }}</p>
                    </div>
                    <div class="space-y-1">
                        <Label for="kode_dept">Department Code</Label>
                        <Input id="kode_dept" :model-value="department.kode_dept" class="w-full" disabled />
                        <p class="text-xs text-muted-foreground">The department code cannot be changed because it is used by existing records.</p>
                    </div>
                    <div class="space-y-1">
                        <Label for="nama_dept">Department Name</Label>
                        <Input id="nama_dept" v-model="form.nama_dept" class="w-full" maxlength="120" required />
                        <p v-if="form.errors.nama_dept" class="text-xs text-destructive">{{ form.errors.nama_dept }}</p>
                    </div>
                    <div class="space-y-1">
                        <Label for="deskripsi">Description</Label>
                        <Input id="deskripsi" v-model="form.deskripsi" class="w-full" maxlength="255" />
                        <p v-if="form.errors.deskripsi" class="text-xs text-destructive">{{ form.errors.deskripsi }}</p>
                    </div>
                </CardContent>
                <CardFooter class="justify-end gap-2 border-t bg-transparent px-4 py-3 md:px-5">
                    <Button as-child variant="outline">
                        <Link href="/departments">Cancel</Link>
                    </Button>
                    <Button type="submit" :disabled="form.processing">Update Department</Button>
                </CardFooter>
            </Card>
        </form>
    </div>
</template>
