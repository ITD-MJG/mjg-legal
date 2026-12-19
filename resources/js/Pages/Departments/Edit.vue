<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3'

const props = defineProps({
    department: { type: Object, required: true },
})

const form = useForm({
    nama_dept: props.department.nama_dept || '',
    deskripsi: props.department.deskripsi || '',
})

const submit = () => form.put(`/departments/${props.department.id}`)
</script>

<template>
    <Head :title="`Edit Department ${department.kode_dept}`" />
    <div class="space-y-5">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="space-y-1">
                <h1 class="text-2xl font-semibold tracking-tight">Edit Department</h1>
                <p class="text-sm text-muted-foreground">Update department information for {{ department.kode_dept }}.</p>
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
                    <input id="kode_dept" :value="department.kode_dept" class="input w-full" disabled />
                    <p class="text-xs text-muted-foreground">The department code cannot be changed because it is used by existing records.</p>
                </div>
                <div class="space-y-1">
                    <label class="label" for="nama_dept">Department Name</label>
                    <input id="nama_dept" v-model="form.nama_dept" class="input w-full" maxlength="120" required />
                    <p v-if="form.errors.nama_dept" class="text-xs text-destructive">{{ form.errors.nama_dept }}</p>
                </div>
                <div class="space-y-1">
                    <label class="label" for="deskripsi">Description</label>
                    <input id="deskripsi" v-model="form.deskripsi" class="input w-full" maxlength="255" />
                    <p v-if="form.errors.deskripsi" class="text-xs text-destructive">{{ form.errors.deskripsi }}</p>
                </div>
            </div>
            <div class="flex justify-end gap-2 border-t px-4 py-3 md:px-5">
                <Link href="/departments" class="btn" data-variant="outline">Cancel</Link>
                <button type="submit" class="btn" :disabled="form.processing">Update Department</button>
            </div>
        </form>
    </div>
</template>
