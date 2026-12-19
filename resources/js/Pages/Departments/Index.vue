<script setup>
import { ref, watch } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'

const props = defineProps({
    departments: { type: Array, default: () => [] },
    summary: { type: Object, default: () => ({}) },
    filters: { type: Object, default: () => ({}) },
})

const q = ref(props.filters.q || '')
const filter = ref(props.filters.filter || 'all')
const sort = ref(props.filters.sort || 'code_asc')

watch(() => props.filters, (next) => {
    q.value = next.q || ''
    filter.value = next.filter || 'all'
    sort.value = next.sort || 'code_asc'
})

const applyFilters = () => {
    const params = {}
    if (q.value.trim()) params.q = q.value.trim()
    if (filter.value !== 'all') params.filter = filter.value
    if (sort.value !== 'code_asc') params.sort = sort.value
    router.get('/departments', params, { preserveState: true, preserveScroll: true, replace: true })
}

const resetFilters = () => {
    q.value = ''
    filter.value = 'all'
    sort.value = 'code_asc'
    router.get('/departments', {}, { preserveState: true, preserveScroll: true, replace: true })
}

const removeDepartment = (department) => {
    if (!window.confirm(`Delete department ${department.kode_dept}?`)) return
    router.delete(`/departments/${department.id}`, { preserveScroll: true })
}
</script>

<template>
    <Head title="Departments" />
    <div class="space-y-5">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="space-y-1">
                <h1 class="text-2xl font-semibold tracking-tight">Departments</h1>
                <p class="text-sm text-muted-foreground">Manage departments and monitor document coverage across the archive.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <Link href="/departments/create" class="btn">+ Add Department</Link>
            </div>
        </div>

        <section class="card gap-0 overflow-hidden py-0" aria-labelledby="department-overview-heading">
            <div class="border-b px-4 py-4 md:px-5">
                <h2 id="department-overview-heading" class="text-sm font-semibold">Overview</h2>
                <p class="text-xs text-muted-foreground">Department status across the legal document archive.</p>
            </div>
            <div class="grid grid-cols-2 gap-px bg-border md:grid-cols-4">
                <div class="bg-background p-4">
                    <div class="text-xs font-medium text-muted-foreground">Total departments</div>
                    <div class="mt-2 text-2xl font-semibold tabular-nums">{{ summary.total_departments ?? 0 }}</div>
                    <div class="mt-2 text-xs text-muted-foreground">All registered departments</div>
                </div>
                <div class="bg-background p-4">
                    <div class="text-xs font-medium text-muted-foreground">With documents</div>
                    <div class="mt-2 text-2xl font-semibold tabular-nums">{{ summary.with_documents ?? 0 }}</div>
                    <div class="mt-2 text-xs text-muted-foreground">Departments holding records</div>
                </div>
                <div class="bg-background p-4">
                    <div class="text-xs font-medium text-muted-foreground">Empty</div>
                    <div class="mt-2 text-2xl font-semibold tabular-nums">{{ summary.empty_departments ?? 0 }}</div>
                    <div class="mt-2 text-xs text-muted-foreground">No documents assigned yet</div>
                </div>
                <div class="bg-background p-4">
                    <div class="text-xs font-medium text-muted-foreground">Total documents</div>
                    <div class="mt-2 text-2xl font-semibold tabular-nums">{{ summary.total_documents ?? 0 }}</div>
                    <div class="mt-2 text-xs text-muted-foreground">Across every department</div>
                </div>
            </div>
        </section>

        <div class="card gap-0 overflow-hidden py-0">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b px-4 py-3 md:px-5">
                <div>
                    <h2 class="text-sm font-semibold">Department list</h2>
                    <p class="text-xs text-muted-foreground">{{ departments.length }} department(s) shown</p>
                </div>
                <form class="flex w-full flex-wrap items-center gap-2 sm:w-auto" role="search" @submit.prevent="applyFilters">
                    <div class="relative w-full sm:w-56">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground">
                            <circle cx="11" cy="11" r="8" />
                            <path d="m21 21-4.3-4.3" />
                        </svg>
                        <input v-model="q" type="search" name="q" class="input h-9 w-full pl-8" placeholder="Search code, name, description..." aria-label="Search departments" />
                    </div>
                    <select v-model="filter" class="select w-full sm:w-40" aria-label="Filter departments">
                        <option value="all">All Departments</option>
                        <option value="with_docs">With Documents</option>
                        <option value="empty">Empty</option>
                    </select>
                    <select v-model="sort" class="select w-full sm:w-40" aria-label="Sort departments">
                        <option value="code_asc">Code A–Z</option>
                        <option value="code_desc">Code Z–A</option>
                        <option value="name_asc">Name A–Z</option>
                        <option value="name_desc">Name Z–A</option>
                        <option value="newest">Newest</option>
                    </select>
                    <button type="submit" class="btn">Apply</button>
                    <button type="button" class="btn" data-variant="outline" @click="resetFilters">Reset</button>
                </form>
            </div>
            <div class="overflow-x-auto px-0">
                <table class="table w-full min-w-[760px] text-sm">
                    <thead class="bg-muted/40 text-xs text-muted-foreground">
                        <tr class="border-b text-left">
                            <th class="w-[140px] p-3 font-medium">Code</th>
                            <th class="w-[220px] p-3 font-medium">Department Name</th>
                            <th class="p-3 font-medium">Description</th>
                            <th class="w-[120px] p-3 font-medium">Documents</th>
                            <th class="w-[130px] p-3 font-medium">Created</th>
                            <th class="w-[170px] p-3 font-medium">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="department in departments" :key="department.id" class="border-b align-top transition-colors last:border-0 hover:bg-muted/30">
                            <td class="whitespace-nowrap p-3 font-medium">{{ department.kode_dept }}</td>
                            <td class="whitespace-normal p-3">{{ department.nama_dept }}</td>
                            <td class="whitespace-normal p-3 text-muted-foreground">{{ department.deskripsi || '—' }}</td>
                            <td class="whitespace-nowrap p-3">
                                <span class="badge border" data-variant="outline">{{ department.documents_count }}</span>
                            </td>
                            <td class="whitespace-nowrap p-3 text-muted-foreground">{{ department.created_at || '—' }}</td>
                            <td class="whitespace-nowrap p-3">
                                <div class="flex flex-wrap gap-1">
                                    <Link :href="`/departments/${department.id}/edit`" class="btn" data-variant="outline" data-size="sm">Edit</Link>
                                    <button type="button" class="btn" data-variant="destructive" data-size="sm" @click="removeDepartment(department)">Delete</button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!departments.length">
                            <td colspan="6" class="whitespace-normal p-8 text-center text-muted-foreground">No departments found.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>
