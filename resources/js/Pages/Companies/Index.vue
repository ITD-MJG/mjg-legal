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
    companies: { type: Array, default: () => [] },
    summary: { type: Object, default: () => ({}) },
    filters: { type: Object, default: () => ({}) },
})

const LEGACY_SORTS = {
    code_asc: ['kode_company', 'asc'],
    code_desc: ['kode_company', 'desc'],
    name_asc: ['nama_company', 'asc'],
    name_desc: ['nama_company', 'desc'],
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

watch(() => props.filters, (next) => {
    q.value = next.q || ''
    filter.value = next.filter || 'all'
    const [column, dir] = resolveSort(next)
    sortColumn.value = column
    sortDir.value = dir
})

const applyFilters = () => {
    const params = {}
    if (q.value.trim()) params.q = q.value.trim()
    if (filter.value !== 'all') params.filter = filter.value
    if (sortColumn.value !== 'kode_company' || sortDir.value !== 'asc') {
        params.sort = sortColumn.value
        params.dir = sortDir.value
    }
    router.get('/companies', params, { preserveState: true, preserveScroll: true, replace: true })
}

const resetFilters = () => {
    q.value = ''
    filter.value = 'all'
    sortColumn.value = 'kode_company'
    sortDir.value = 'asc'
    router.get('/companies', {}, { preserveState: true, preserveScroll: true, replace: true })
}

const setSort = ({ column, direction }) => {
    sortColumn.value = column
    sortDir.value = direction === 'desc' ? 'desc' : 'asc'
    applyFilters()
}

const removeCompany = (company) => {
    if (!window.confirm(`Delete company ${company.kode_company}?`)) return
    router.delete(`/companies/${company.uuid}`, { preserveScroll: true })
}
</script>

<template>
    <Head title="Companies" />
    <div class="space-y-5">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="space-y-1">
                <h1 class="text-2xl font-semibold tracking-tight">Companies</h1>
                <p class="text-sm text-muted-foreground">Manage companies and their departments across the archive.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <Button as-child>
                    <Link href="/companies/create">+ Add Company</Link>
                </Button>
            </div>
        </div>

        <Card class="gap-0 overflow-hidden py-0" aria-labelledby="company-overview-heading">
            <CardHeader class="border-b px-4 py-4 md:px-5">
                <CardTitle id="company-overview-heading" class="text-sm font-semibold">Overview</CardTitle>
                <CardDescription class="text-xs">Company and department coverage across the legal document archive.</CardDescription>
            </CardHeader>
            <CardContent class="grid grid-cols-2 gap-px bg-border p-0 md:grid-cols-4">
                <div class="bg-background p-4">
                    <div class="text-xs font-medium text-muted-foreground">Total companies</div>
                    <div class="mt-2 text-2xl font-semibold tabular-nums">{{ summary.total_companies ?? 0 }}</div>
                    <div class="mt-2 text-xs text-muted-foreground">All registered companies</div>
                </div>
                <div class="bg-background p-4">
                    <div class="text-xs font-medium text-muted-foreground">With departments</div>
                    <div class="mt-2 text-2xl font-semibold tabular-nums">{{ summary.with_departments ?? 0 }}</div>
                    <div class="mt-2 text-xs text-muted-foreground">Companies with departments</div>
                </div>
                <div class="bg-background p-4">
                    <div class="text-xs font-medium text-muted-foreground">Empty</div>
                    <div class="mt-2 text-2xl font-semibold tabular-nums">{{ summary.empty_companies ?? 0 }}</div>
                    <div class="mt-2 text-xs text-muted-foreground">No departments assigned yet</div>
                </div>
                <div class="bg-background p-4">
                    <div class="text-xs font-medium text-muted-foreground">Total departments</div>
                    <div class="mt-2 text-2xl font-semibold tabular-nums">{{ summary.total_departments ?? 0 }}</div>
                    <div class="mt-2 text-xs text-muted-foreground">Across every company</div>
                </div>
            </CardContent>
        </Card>

        <Card class="gap-0 overflow-hidden py-0">
            <CardHeader class="flex flex-wrap items-center justify-between gap-3 border-b px-4 py-3 md:px-5">
                <div>
                    <CardTitle class="text-sm font-semibold">Company list</CardTitle>
                    <CardDescription class="text-xs">{{ companies.length }} company(s) shown</CardDescription>
                </div>
                <form class="flex w-full flex-wrap items-center gap-2 sm:w-auto" role="search" @submit.prevent="applyFilters">
                    <div class="relative w-full sm:w-56">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground">
                            <circle cx="11" cy="11" r="8" />
                            <path d="m21 21-4.3-4.3" />
                        </svg>
                        <Input v-model="q" type="search" name="q" class="w-full pl-8" placeholder="Search code, name, description..." aria-label="Search companies" />
                    </div>
                    <NativeSelect v-model="filter" class="w-full sm:w-40" aria-label="Filter companies">
                        <NativeSelectOption value="all">All Companies</NativeSelectOption>
                        <NativeSelectOption value="with_departments">With Departments</NativeSelectOption>
                        <NativeSelectOption value="empty">Empty</NativeSelectOption>
                    </NativeSelect>
                    <Button type="submit">Apply</Button>
                    <Button type="button" variant="outline" @click="resetFilters">Reset</Button>
                </form>
            </CardHeader>
            <Table class="min-w-[820px]">
                <TableHeader class="bg-muted/40 text-xs text-muted-foreground">
                    <TableRow class="border-b text-left">
                        <SortableTableHead label="Code" column="kode_company" :sort="sortColumn" :dir="sortDir" class="w-[140px] p-3 font-medium" @sort="setSort" />
                        <SortableTableHead label="Company Name" column="nama_company" :sort="sortColumn" :dir="sortDir" class="w-[240px] p-3 font-medium" @sort="setSort" />
                        <SortableTableHead label="Description" column="deskripsi" :sort="sortColumn" :dir="sortDir" class="p-3 font-medium" @sort="setSort" />
                        <SortableTableHead label="Departments" column="departments_count" :sort="sortColumn" :dir="sortDir" class="w-[130px] p-3 font-medium" @sort="setSort" />
                        <SortableTableHead label="Created" column="created_at" :sort="sortColumn" :dir="sortDir" class="w-[130px] p-3 font-medium" @sort="setSort" />
                        <TableHead class="w-[210px] p-3 font-medium">Actions</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow v-for="company in companies" :key="company.id" class="border-b align-top transition-colors last:border-0 hover:bg-muted/30">
                        <TableCell class="whitespace-nowrap p-3 font-medium align-top">{{ company.kode_company }}</TableCell>
                        <TableCell class="whitespace-normal p-3 align-top">{{ company.nama_company }}</TableCell>
                        <TableCell class="whitespace-normal p-3 text-muted-foreground align-top">{{ company.deskripsi || '—' }}</TableCell>
                        <TableCell class="whitespace-nowrap p-3 align-top">
                            <Badge variant="outline">{{ company.departments_count }}</Badge>
                        </TableCell>
                        <TableCell class="whitespace-nowrap p-3 text-muted-foreground align-top">{{ company.created_at || '—' }}</TableCell>
                        <TableCell class="whitespace-nowrap p-3 align-top">
                            <div class="flex flex-wrap gap-1">
                                <Button as-child variant="outline" size="sm">
                                    <Link :href="`/companies/${company.uuid}`">View</Link>
                                </Button>
                                <Button as-child variant="outline" size="sm">
                                    <Link :href="`/companies/${company.uuid}/edit`">Edit</Link>
                                </Button>
                                <Button type="button" variant="destructive" size="sm" @click="removeCompany(company)">Delete</Button>
                            </div>
                        </TableCell>
                    </TableRow>
                    <TableRow v-if="!companies.length">
                        <TableCell colspan="6" class="whitespace-normal p-8 text-center text-muted-foreground">No companies found.</TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </Card>
    </div>
</template>
