<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3'
import { Button } from '@/Components/ui/button'
import { Card, CardContent, CardFooter, CardHeader, CardTitle } from '@/Components/ui/card'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'

const form = useForm({ kode_company: '', nama_company: '', deskripsi: '' })
const submit = () => form.post('/companies/create')
</script>

<template>
    <Head title="Add Company" />
    <div class="space-y-5">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="space-y-1">
                <h1 class="text-2xl font-semibold tracking-tight">Add Company</h1>
                <p class="text-sm text-muted-foreground">Create a company to group its departments and legal documents.</p>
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
                        <Input id="kode_company" v-model="form.kode_company" class="w-full" maxlength="30" required placeholder="e.g. MJG" />
                        <p v-if="form.errors.kode_company" class="text-xs text-destructive">{{ form.errors.kode_company }}</p>
                    </div>
                    <div class="space-y-1">
                        <Label for="nama_company">Company Name</Label>
                        <Input id="nama_company" v-model="form.nama_company" class="w-full" maxlength="120" required placeholder="e.g. Medquest Jaya Global" />
                        <p v-if="form.errors.nama_company" class="text-xs text-destructive">{{ form.errors.nama_company }}</p>
                    </div>
                    <div class="space-y-1">
                        <Label for="deskripsi">Description</Label>
                        <Input id="deskripsi" v-model="form.deskripsi" class="w-full" maxlength="255" placeholder="Optional short description" />
                        <p v-if="form.errors.deskripsi" class="text-xs text-destructive">{{ form.errors.deskripsi }}</p>
                    </div>
                </CardContent>
                <CardFooter class="justify-end gap-2 border-t bg-transparent px-4 py-3 md:px-5">
                    <Button as-child variant="outline">
                        <Link href="/companies">Cancel</Link>
                    </Button>
                    <Button type="submit" :disabled="form.processing">Save Company</Button>
                </CardFooter>
            </Card>
        </form>
    </div>
</template>
