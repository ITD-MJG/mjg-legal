<script setup>
import { reactive } from 'vue'
import { Head, router } from '@inertiajs/vue3'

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
                <button type="button" class="btn" data-variant="outline" @click="printPage">Print</button>
                <a :href="downloadUrl()" class="btn">Download XLSX</a>
            </div>
        </div>

        <div class="flex gap-2 print:hidden">
            <button type="button" class="btn" :data-variant="f.dataset === 'agreements' ? undefined : 'outline'" @click="switchDataset('agreements')">Agreements</button>
            <button type="button" class="btn" :data-variant="f.dataset === 'deadlines' ? undefined : 'outline'" @click="switchDataset('deadlines')">Deadline Monitoring</button>
        </div>

        <form class="card print:hidden" @submit.prevent="apply">
            <div class="card-content grid gap-3 p-4 md:grid-cols-4 lg:grid-cols-6">
                <div class="space-y-1"><label class="label text-xs">Department</label><select v-model="f.dept" class="select w-full"><option value="ALL">All Departments</option><option v-for="d in departments" :key="d.kode_dept" :value="d.kode_dept">{{ d.kode_dept }}</option></select></div>
                <div class="space-y-1"><label class="label text-xs">Company</label><select v-model="f.company" class="select w-full"><option value="ALL">All Companies</option><option v-for="c in companyOptions" :key="c" :value="c">{{ c }}</option></select></div>
                <div class="space-y-1"><label class="label text-xs">Document Type</label><select v-model="f.doc_type" class="select w-full"><option value="ALL">All Types</option><option value="COOPERATION">Cooperation Agreement</option><option value="COMPANY">Original Company Doc</option><option value="PRINCIPAL">Principal Document</option><option value="DRAFTING_REVIEW">Drafting / Review Log</option></select></div>
                <div class="space-y-1"><label class="label text-xs">Process</label><select v-model="f.proses" class="select w-full"><option value="ALL">All Process</option><option value="PENGAJUAN">PENGAJUAN</option><option value="BERJALAN">BERJALAN</option><option value="SELESAI">SELESAI</option><option value="CANCELED">CANCELED</option></select></div>
                <div class="space-y-1"><label class="label text-xs">Expiry Status</label><select v-model="f.status" class="select w-full"><option value="ALL">All Status</option><option value="EXPIRED">Expired</option><option value="H90_60">H-90 to H-60</option><option value="H30_14">H-30 to H-14</option><option value="H7_3">H-7 to H-3</option><option value="DEADLINE_ALL">Deadline (H-90 to H-0)</option><option value="ACTIVE">Active / No Expiry</option></select></div>
                <div class="space-y-1"><label class="label text-xs">Date Field</label><select v-model="f.date_field" class="select w-full"><option value="">Any</option><option value="effective_date">Effective Date</option><option value="expiry_date">Expiry Date</option><option value="created_at">Input Date</option><option value="tanggal_selesai">Tanggal Selesai</option></select></div>
                <div class="space-y-1"><label class="label text-xs">Date From</label><input v-model="f.date_from" class="input w-full" placeholder="dd/mm/yyyy" /></div>
                <div class="space-y-1"><label class="label text-xs">Date To</label><input v-model="f.date_to" class="input w-full" placeholder="dd/mm/yyyy" /></div>
                <div class="space-y-1 md:col-span-2"><label class="label text-xs">Search</label><input v-model="f.q" type="search" class="input w-full" /></div>
                <div class="flex items-end gap-2 md:col-span-2"><button type="submit" class="btn">Apply Filters</button><button type="button" class="btn" data-variant="outline" @click="router.get('/export')">Reset</button></div>
            </div>
        </form>

        <div class="card overflow-x-auto">
            <div class="space-y-1 border-b p-4 text-center">
                <div v-if="dataset.form_meta?.show_form_meta" class="flex flex-wrap justify-between gap-2 text-xs text-muted-foreground">
                    <span>Doc No: {{ dataset.form_meta.doc_no }}</span>
                    <span>Effective: {{ dataset.form_meta.effective_date }}</span>
                    <span>Revision: {{ dataset.form_meta.revision_no }}</span>
                    <span>Page: {{ dataset.form_meta.page_no }}</span>
                </div>
                <h2 class="font-semibold">{{ dataset.title }}</h2>
                <p v-if="dataset.subtitle" class="text-sm text-muted-foreground">{{ dataset.subtitle }}</p>
            </div>
            <table class="w-full border-collapse text-xs">
                <thead>
                    <tr v-if="dataset.header_groups?.length">
                        <th v-for="(g, i) in dataset.header_groups" :key="i" :colspan="g.colspan" class="border p-2 text-center font-semibold">{{ g.label }}</th>
                    </tr>
                    <tr>
                        <th v-for="(col, i) in dataset.columns || []" :key="i" class="border p-2 text-left font-semibold" :style="col.width ? { width: col.width } : {}">{{ col.label }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(row, ri) in dataset.rows || []" :key="ri" :class="row.row_state">
                        <td v-for="(cell, ci) in row.cells || []" :key="ci" class="border p-2 align-top" :class="{ 'text-center': cell.center, 'font-semibold': cell.bold, 'whitespace-pre-wrap': String(cell.text || '').includes('\n') }">{{ cell.text }}</td>
                    </tr>
                    <tr v-if="!(dataset.rows || []).length"><td :colspan="(dataset.columns || []).length || 1" class="border p-6 text-center text-muted-foreground">No data found.</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
