<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3'

const form = useForm({ kode_dept: '', nama_dept: '', deskripsi: '' })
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
            <Link href="/departments" class="btn" data-variant="outline">Back to Departments</Link>
        </div>

        <form class="card max-w-2xl gap-0 py-0" @submit.prevent="submit">
            <div class="border-b px-4 py-3 md:px-5">
                <h2 class="text-sm font-semibold">Department details</h2>
            </div>
            <div class="space-y-4 p-4 md:p-5">
                <div class="space-y-1">
                    <label class="label" for="kode_dept">Department Code</label>
                    <input id="kode_dept" v-model="form.kode_dept" class="input w-full" maxlength="30" required placeholder="e.g. MHO" />
                    <p v-if="form.errors.kode_dept" class="text-xs text-destructive">{{ form.errors.kode_dept }}</p>
                </div>
                <div class="space-y-1">
                    <label class="label" for="nama_dept">Department Name</label>
                    <input id="nama_dept" v-model="form.nama_dept" class="input w-full" maxlength="120" required placeholder="e.g. Legal Operations" />
                    <p v-if="form.errors.nama_dept" class="text-xs text-destructive">{{ form.errors.nama_dept }}</p>
                </div>
                <div class="space-y-1">
                    <label class="label" for="deskripsi">Description</label>
                    <input id="deskripsi" v-model="form.deskripsi" class="input w-full" maxlength="255" placeholder="Optional short description" />
                    <p v-if="form.errors.deskripsi" class="text-xs text-destructive">{{ form.errors.deskripsi }}</p>
                </div>
            </div>
            <div class="flex justify-end gap-2 border-t px-4 py-3 md:px-5">
                <Link href="/departments" class="btn" data-variant="outline">Cancel</Link>
                <button type="submit" class="btn" :disabled="form.processing">Save Department</button>
            </div>
        </form>
    </div>
</template>
