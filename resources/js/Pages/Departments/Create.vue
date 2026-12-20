<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3'
import { Button } from '@/Components/ui/button'
import { Card, CardContent, CardFooter, CardHeader, CardTitle } from '@/Components/ui/card'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import { NativeSelect, NativeSelectOption } from '@/Components/ui/native-select'

const props = defineProps({
    companies: { type: Array, default: () => [] },
    selected_company_id: { type: Number, default: null },
})

const form = useForm({
    company_id: props.selected_company_id ? String(props.selected_company_id) : '',
    kode_dept: '',
    nama_dept: '',
    deskripsi: '',
})
const submit = () => form.post('/departments/create')
</script>

<template>
    <Head title="Add Department" />
    <div class="space-y-5">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="space-y-1">
                <h1 class="text-2xl font-semibold tracking-tight">Add Department</h1>
                <p class="text-sm text-muted-foreground">Create a department for grouping legal documents.</p>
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
                        <Input id="kode_dept" v-model="form.kode_dept" class="w-full" maxlength="30" required placeholder="e.g. MHO" />
                        <p v-if="form.errors.kode_dept" class="text-xs text-destructive">{{ form.errors.kode_dept }}</p>
                    </div>
                    <div class="space-y-1">
                        <Label for="nama_dept">Department Name</Label>
                        <Input id="nama_dept" v-model="form.nama_dept" class="w-full" maxlength="120" required placeholder="e.g. Legal Operations" />
                        <p v-if="form.errors.nama_dept" class="text-xs text-destructive">{{ form.errors.nama_dept }}</p>
                    </div>
                    <div class="space-y-1">
                        <Label for="deskripsi">Description</Label>
                        <Input id="deskripsi" v-model="form.deskripsi" class="w-full" maxlength="255" placeholder="Optional short description" />
                        <p v-if="form.errors.deskripsi" class="text-xs text-destructive">{{ form.errors.deskripsi }}</p>
                    </div>
                </CardContent>
                <CardFooter class="justify-end gap-2 border-t bg-transparent px-4 py-3 md:px-5">
                    <Button as-child variant="outline">
                        <Link href="/departments">Cancel</Link>
                    </Button>
                    <Button type="submit" :disabled="form.processing">Save Department</Button>
                </CardFooter>
            </Card>
        </form>
    </div>
</template>
