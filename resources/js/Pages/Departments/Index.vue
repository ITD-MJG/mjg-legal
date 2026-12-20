<script setup>
import { ref, watch } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import { Badge } from '@/Components/ui/badge'
import { Button } from '@/Components/ui/button'
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/Components/ui/card'
import { Input } from '@/Components/ui/input'
import { NativeSelect, NativeSelectOption } from '@/Components/ui/native-select'
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/Components/ui/table'
import SortableTableHead from '@/Components/SortableTableHead.vue'

const props = defineProps({
    departments: { type: Array, default: () => [] },
    companies: { type: Array, default: () => [] },
    summary: { type: Object, default: () => ({}) },
    filters: { type: Object, default: () => ({}) },
})

const LEGACY_SORTS = {
    code_asc: ['kode_dept', 'asc'],
    code_desc: ['kode_dept', 'desc'],
    name_asc: ['nama_dept', 'asc'],
    name_desc: ['nama_dept', 'desc'],
    newest: ['created_at', 'desc'],
}
const resolveSort = (filters) => {
    const key = filters.sort || 'code_asc'
    const mapped = LEGACY_SORTS[key] || [key, 'asc']
    return [mapped[0], filters.dir || mapped[1]]
}

const q = ref(props.filters.q || '')
const filter = ref(props.filters.filter || 'all')
const [initialColumn, initialDir] = resolveSort(props.filters)
const sortColumn = ref(initialColumn)
const sortDir = ref(initialDir)
const companyId = ref(props.filters.company_id || '')

watch(() => props.filters, (next) => {
    q.value = next.q || ''
    filter.value = next.filter || 'all'
    const [column, dir] = resolveSort(next)
    sortColumn.value = column
    sortDir.value = dir
    companyId.value = next.company_id || ''
})

const applyFilters = () => {
    const params = {}
    if (q.value.trim()) params.q = q.value.trim()
    if (filter.value !== 'all') params.filter = filter.value
    if (sortColumn.value !== 'kode_dept' || sortDir.value !== 'asc') {
        params.sort = sortColumn.value
        params.dir = sortDir.value
    }
    if (companyId.value) params.company_id = companyId.value
    router.get('/departments', params, { preserveState: true, preserveScroll: true, replace: true })
}

const resetFilters = () => {
    q.value = ''
    filter.value = 'all'
    sortColumn.value = 'kode_dept'
    sortDir.value = 'asc'
    companyId.value = ''
    router.get('/departments', {}, { preserveState: true, preserveScroll: true, replace: true })
}

const setSort = ({ column, direction }) => {
    sortColumn.value = column
    sortDir.value = direction === 'desc' ? 'desc' : 'asc'
    applyFilters()
}

const removeDepartment = (department) => {
    if (!window.confirm(`Delete department ${department.kode_dept}?`)) return
    router.delete(`/departments/${department.uuid}`, { preserveScroll: true })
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
                <Button as-child>
                    <Link href="/departments/create">+ Add Department</Link>
                </Button>
            </div>
        </div>

        <Card class="gap-0 overflow-hidden py-0" aria-labelledby="department-overview-heading">
            <CardHeader class="border-b px-4 py-4 md:px-5">
                <CardTitle id="department-overview-heading" class="text-sm font-semibold">Overview</CardTitle>
                <CardDescription class="text-xs">Department status across the legal document archive.</CardDescription>
            </CardHeader>
            <CardContent class="grid grid-cols-2 gap-px bg-border p-0 md:grid-cols-4">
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
            </CardContent>
        </Card>

        <Card class="gap-0 overflow-hidden py-0">
            <CardHeader class="flex flex-wrap items-center justify-between gap-3 border-b px-4 py-3 md:px-5">
                <div>
                    <CardTitle class="text-sm font-semibold">Department list</CardTitle>
                    <CardDescription class="text-xs">{{ departments.length }} department(s) shown</CardDescription>
                </div>
                <form class="flex w-full flex-wrap items-center gap-2 sm:w-auto" role="search" @submit.prevent="applyFilters">
                    <div class="relative w-full sm:w-56">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground">
                            <circle cx="11" cy="11" r="8" />
                            <path d="m21 21-4.3-4.3" />
                        </svg>
                        <Input v-model="q" type="search" name="q" class="w-full pl-8" placeholder="Search code, name, description..." aria-label="Search departments" />
                    </div>
                    <NativeSelect v-model="companyId" class="w-full sm:w-44" aria-label="Filter by company">
                        <NativeSelectOption value="">All Companies</NativeSelectOption>
                        <NativeSelectOption v-for="company in companies" :key="company.id" :value="String(company.id)">
                            {{ company.kode_company }} — {{ company.nama_company }}
                        </NativeSelectOption>
                    </NativeSelect>
                    <NativeSelect v-model="filter" class="w-full sm:w-40" aria-label="Filter departments">
                        <NativeSelectOption value="all">All Departments</NativeSelectOption>
                        <NativeSelectOption value="with_docs">With Documents</NativeSelectOption>
                        <NativeSelectOption value="empty">Empty</NativeSelectOption>
                    </NativeSelect>
                    <Button type="submit">Apply</Button>
                    <Button type="button" variant="outline" @click="resetFilters">Reset</Button>
                </form>
            </CardHeader>
            <Table class="min-w-[880px]">
                <TableHeader class="bg-muted/40 text-xs text-muted-foreground">
                    <TableRow class="border-b text-left">
                        <SortableTableHead label="Code" column="kode_dept" :sort="sortColumn" :dir="sortDir" class="w-[140px] p-3 font-medium" @sort="setSort" />
                        <SortableTableHead label="Department Name" column="nama_dept" :sort="sortColumn" :dir="sortDir" class="w-[220px] p-3 font-medium" @sort="setSort" />
                        <SortableTableHead label="Company" column="company" :sort="sortColumn" :dir="sortDir" class="w-[190px] p-3 font-medium" @sort="setSort" />
                        <SortableTableHead label="Description" column="deskripsi" :sort="sortColumn" :dir="sortDir" class="p-3 font-medium" @sort="setSort" />
                        <SortableTableHead label="Documents" column="agreements_count" :sort="sortColumn" :dir="sortDir" class="w-[120px] p-3 font-medium" @sort="setSort" />
                        <SortableTableHead label="Created" column="created_at" :sort="sortColumn" :dir="sortDir" class="w-[130px] p-3 font-medium" @sort="setSort" />
                        <TableHead class="w-[170px] p-3 font-medium">Actions</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow v-for="department in departments" :key="department.id" class="border-b align-top transition-colors last:border-0 hover:bg-muted/30">
                        <TableCell class="whitespace-nowrap p-3 font-medium align-top">{{ department.kode_dept }}</TableCell>
                        <TableCell class="whitespace-normal p-3 align-top">{{ department.nama_dept }}</TableCell>
                        <TableCell class="whitespace-normal p-3 align-top">
                            <template v-if="department.company">
                                <Link :href="`/companies/${department.company.uuid}`" class="font-medium text-primary hover:underline">
                                    {{ department.company.kode_company }}
                                </Link>
                                <div class="text-xs text-muted-foreground">{{ department.company.nama_company }}</div>
                            </template>
                            <span v-else class="text-muted-foreground">—</span>
                        </TableCell>
                        <TableCell class="whitespace-normal p-3 text-muted-foreground align-top">{{ department.deskripsi || '—' }}</TableCell>
                        <TableCell class="whitespace-nowrap p-3 align-top">
                            <Badge variant="outline">{{ department.documents_count }}</Badge>
                        </TableCell>
                        <TableCell class="whitespace-nowrap p-3 text-muted-foreground align-top">{{ department.created_at || '—' }}</TableCell>
                        <TableCell class="whitespace-nowrap p-3 align-top">
                            <div class="flex flex-wrap gap-1">
                                <Button as-child variant="outline" size="sm">
                                    <Link :href="`/departments/${department.uuid}/edit`">Edit</Link>
                                </Button>
                                <Button type="button" variant="destructive" size="sm" @click="removeDepartment(department)">Delete</Button>
                            </div>
                        </TableCell>
                    </TableRow>
                    <TableRow v-if="!departments.length">
                        <TableCell colspan="7" class="whitespace-normal p-8 text-center text-muted-foreground">No departments found.</TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </Card>
    </div>
</template>
