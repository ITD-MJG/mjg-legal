<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3'
import { Button } from '@/Components/ui/button'
import { Card, CardContent, CardFooter, CardHeader, CardTitle } from '@/Components/ui/card'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'

const props = defineProps({
    company: { type: Object, required: true },
})

const form = useForm({
    nama_company: props.company.nama_company || '',
    deskripsi: props.company.deskripsi || '',
})

const submit = () => form.put(`/companies/${props.company.uuid}`)
</script>

<template>
    <Head :title="`Edit Company ${company.kode_company}`" />
    <div class="space-y-5">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="space-y-1">
                <h1 class="text-2xl font-semibold tracking-tight">Edit Company</h1>
                <p class="text-sm text-muted-foreground">Update company information for {{ company.kode_company }}.</p>
            </div>
            <Button as-child variant="outline">
                <Link href="/companies">Back to Companies</Link>
            </Button>
        </div>

        <form class="max-w-2xl" @submit.prevent="submit">
            <Card class="gap-0 py-0">
                <CardHeader class="border-b px-4 py-3 md:px-5">
                    <CardTitle class="text-sm font-semibold">Company details</CardTitle>
                </CardHeader>
                <CardContent class="space-y-4 p-4 md:p-5">
                    <div class="space-y-1">
                        <Label for="kode_company">Company Code</Label>
                        <Input id="kode_company" :model-value="company.kode_company" class="w-full" disabled />
                        <p class="text-xs text-muted-foreground">The company code cannot be changed because it is used by existing records.</p>
                    </div>
                    <div class="space-y-1">
                        <Label for="nama_company">Company Name</Label>
                        <Input id="nama_company" v-model="form.nama_company" class="w-full" maxlength="120" required />
                        <p v-if="form.errors.nama_company" class="text-xs text-destructive">{{ form.errors.nama_company }}</p>
                    </div>
                    <div class="space-y-1">
                        <Label for="deskripsi">Description</Label>
                        <Input id="deskripsi" v-model="form.deskripsi" class="w-full" maxlength="255" />
                        <p v-if="form.errors.deskripsi" class="text-xs text-destructive">{{ form.errors.deskripsi }}</p>
                    </div>
                </CardContent>
                <CardFooter class="justify-end gap-2 border-t bg-transparent px-4 py-3 md:px-5">
                    <Button as-child variant="outline">
                        <Link href="/companies">Cancel</Link>
                    </Button>
                    <Button type="submit" :disabled="form.processing">Update Company</Button>
                </CardFooter>
            </Card>
        </form>
    </div>
</template>
