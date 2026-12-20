<script setup>
import { reactive } from 'vue'
import { Head, router } from '@inertiajs/vue3'
import { Button } from '@/Components/ui/button'
import { Card, CardContent } from '@/Components/ui/card'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import { NativeSelect, NativeSelectOption } from '@/Components/ui/native-select'
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/Components/ui/table'

const props = defineProps({
    datasetMode: { type: String, default: 'agreements' },
    dataset: { type: Object, default: () => ({}) },
    filters: { type: Object, default: () => ({}) },
    departments: { type: Array, default: () => [] },
    companyOptions: { type: Array, default: () => [] },
})
const f = reactive({
    dataset: props.datasetMode || 'agreements',
    dept: props.filters?.selectedDept || 'ALL',
    company: props.filters?.selectedCompany || 'ALL',
    doc_type: props.filters?.selectedDocType || 'ALL',
    proses: props.filters?.selectedProses || 'ALL',
    status: props.filters?.selectedStatus || 'ALL',
    date_field: props.filters?.selectedDateField || '',
    date_from: props.filters?.dateFrom || '',
    date_to: props.filters?.dateTo || '',
    q: props.filters?.searchQuery || '',
})
const buildParams = (extra = {}) => {
    const params = {}
    Object.entries({ ...f, ...extra }).forEach(([key, value]) => {
        if (value !== '' && value !== null && value !== undefined) params[key] = value
    })
    return params
}
const apply = () => router.get('/export', buildParams(), { preserveState: true, preserveScroll: true })
const switchDataset = (mode) => { f.dataset = mode; router.get('/export', buildParams({ dataset: mode }), { preserveState: true, preserveScroll: true }) }
const downloadUrl = () => {
    const params = new URLSearchParams(buildParams({ download: 'xlsx' }))
    return `/export?${params.toString()}`
}
const printPage = () => window.print()
</script>

<template>
    <Head title="Export Documents" />
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h1 class="text-2xl font-semibold">Export Documents</h1>
                <p class="text-sm text-muted-foreground">Preview and download filtered legal document data.</p>
            </div>
            <div class="flex gap-2 print:hidden">
                <Button type="button" variant="outline" @click="printPage">Print</Button>
                <Button as-child>
                    <a :href="downloadUrl()">Download XLSX</a>
                </Button>
            </div>
        </div>

        <div class="flex gap-2 print:hidden">
            <Button type="button" :variant="f.dataset === 'agreements' ? 'default' : 'outline'" @click="switchDataset('agreements')">Agreements</Button>
            <Button type="button" :variant="f.dataset === 'deadlines' ? 'default' : 'outline'" @click="switchDataset('deadlines')">Deadline Monitoring</Button>
        </div>

        <form class="print:hidden" @submit.prevent="apply">
            <Card>
                <CardContent class="grid gap-3 p-4 md:grid-cols-4 lg:grid-cols-6">
                    <div class="space-y-1">
                        <Label for="export-dept" class="text-xs">Department</Label>
                        <NativeSelect id="export-dept" v-model="f.dept" class="w-full">
                            <NativeSelectOption value="ALL">All Departments</NativeSelectOption>
                            <NativeSelectOption v-for="d in departments" :key="d.kode_dept" :value="d.kode_dept">{{ d.kode_dept }}</NativeSelectOption>
                        </NativeSelect>
                    </div>
                    <div class="space-y-1">
                        <Label for="export-company" class="text-xs">Company</Label>
                        <NativeSelect id="export-company" v-model="f.company" class="w-full">
                            <NativeSelectOption value="ALL">All Companies</NativeSelectOption>
                            <NativeSelectOption v-for="c in companyOptions" :key="c" :value="c">{{ c }}</NativeSelectOption>
                        </NativeSelect>
                    </div>
                    <div class="space-y-1">
                        <Label for="export-doc-type" class="text-xs">Document Type</Label>
                        <NativeSelect id="export-doc-type" v-model="f.doc_type" class="w-full">
                            <NativeSelectOption value="ALL">All Types</NativeSelectOption>
                            <NativeSelectOption value="COOPERATION">Cooperation Agreement</NativeSelectOption>
                            <NativeSelectOption value="COMPANY">Original Company Doc</NativeSelectOption>
                            <NativeSelectOption value="PRINCIPAL">Principal Document</NativeSelectOption>
                            <NativeSelectOption value="DRAFTING_REVIEW">Drafting / Review Log</NativeSelectOption>
                        </NativeSelect>
                    </div>
                    <div class="space-y-1">
                        <Label for="export-proses" class="text-xs">Process</Label>
                        <NativeSelect id="export-proses" v-model="f.proses" class="w-full">
                            <NativeSelectOption value="ALL">All Process</NativeSelectOption>
                            <NativeSelectOption value="PENGAJUAN">PENGAJUAN</NativeSelectOption>
                            <NativeSelectOption value="BERJALAN">BERJALAN</NativeSelectOption>
                            <NativeSelectOption value="SELESAI">SELESAI</NativeSelectOption>
                            <NativeSelectOption value="CANCELED">CANCELED</NativeSelectOption>
                        </NativeSelect>
                    </div>
                    <div class="space-y-1">
                        <Label for="export-status" class="text-xs">Expiry Status</Label>
                        <NativeSelect id="export-status" v-model="f.status" class="w-full">
                            <NativeSelectOption value="ALL">All Status</NativeSelectOption>
                            <NativeSelectOption value="EXPIRED">Expired</NativeSelectOption>
                            <NativeSelectOption value="H90_60">H-90 to H-60</NativeSelectOption>
                            <NativeSelectOption value="H30_14">H-30 to H-14</NativeSelectOption>
                            <NativeSelectOption value="H7_3">H-7 to H-3</NativeSelectOption>
                            <NativeSelectOption value="DEADLINE_ALL">Deadline (H-90 to H-0)</NativeSelectOption>
                            <NativeSelectOption value="ACTIVE">Active / No Expiry</NativeSelectOption>
                        </NativeSelect>
                    </div>
                    <div class="space-y-1">
                        <Label for="export-date-field" class="text-xs">Date Field</Label>
                        <NativeSelect id="export-date-field" v-model="f.date_field" class="w-full">
                            <NativeSelectOption value="">Any</NativeSelectOption>
                            <NativeSelectOption value="effective_date">Effective Date</NativeSelectOption>
                            <NativeSelectOption value="expiry_date">Expiry Date</NativeSelectOption>
                            <NativeSelectOption value="created_at">Input Date</NativeSelectOption>
                            <NativeSelectOption value="tanggal_selesai">Tanggal Selesai</NativeSelectOption>
                        </NativeSelect>
                    </div>
                    <div class="space-y-1">
                        <Label for="export-date-from" class="text-xs">Date From</Label>
                        <Input id="export-date-from" v-model="f.date_from" class="w-full" placeholder="dd/mm/yyyy" />
                    </div>
                    <div class="space-y-1">
                        <Label for="export-date-to" class="text-xs">Date To</Label>
                        <Input id="export-date-to" v-model="f.date_to" class="w-full" placeholder="dd/mm/yyyy" />
                    </div>
                    <div class="space-y-1 md:col-span-2">
                        <Label for="export-search" class="text-xs">Search</Label>
                        <Input id="export-search" v-model="f.q" type="search" class="w-full" />
                    </div>
                    <div class="flex items-end gap-2 md:col-span-2">
                        <Button type="submit">Apply Filters</Button>
                        <Button type="button" variant="outline" @click="router.get('/export')">Reset</Button>
                    </div>
                </CardContent>
            </Card>
        </form>

        <Card class="gap-0 overflow-hidden py-0">
            <div class="space-y-1 border-b px-4 py-3 text-center">
                <div v-if="dataset.form_meta?.show_form_meta" class="flex flex-wrap justify-between gap-2 text-xs text-muted-foreground">
                    <span>Doc No: {{ dataset.form_meta.doc_no }}</span>
                    <span>Effective: {{ dataset.form_meta.effective_date }}</span>
                    <span>Revision: {{ dataset.form_meta.revision_no }}</span>
                    <span>Page: {{ dataset.form_meta.page_no }}</span>
                </div>
                <h2 class="font-semibold">{{ dataset.title }}</h2>
                <p v-if="dataset.subtitle" class="text-sm text-muted-foreground">{{ dataset.subtitle }}</p>
            </div>
            <Table class="border-collapse text-xs">
                <TableHeader>
                    <TableRow v-if="dataset.header_groups?.length">
                        <TableHead v-for="(g, i) in dataset.header_groups" :key="i" :colspan="g.colspan" class="border p-2 text-center font-semibold">{{ g.label }}</TableHead>
                    </TableRow>
                    <TableRow>
                        <TableHead v-for="(col, i) in dataset.columns || []" :key="i" class="border p-2 text-left font-semibold" :style="col.width ? { width: col.width } : {}">{{ col.label }}</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow v-for="(row, ri) in dataset.rows || []" :key="ri" :class="row.row_state">
                        <TableCell v-for="(cell, ci) in row.cells || []" :key="ci" class="border p-2 align-top" :class="{ 'text-center': cell.center, 'font-semibold': cell.bold, 'whitespace-pre-wrap': String(cell.text || '').includes('\n') }">{{ cell.text }}</TableCell>
                    </TableRow>
                    <TableRow v-if="!(dataset.rows || []).length"><TableCell :colspan="(dataset.columns || []).length || 1" class="border p-6 text-center text-muted-foreground">No data found.</TableCell></TableRow>
                </TableBody>
            </Table>
        </Card>
    </div>
</template>
