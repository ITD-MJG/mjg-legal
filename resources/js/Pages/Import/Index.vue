<script setup>
import { computed, reactive, ref } from 'vue'
import { Head, router, useForm } from '@inertiajs/vue3'

const props = defineProps({
    importDepts: { type: Array, default: () => [] },
    defaultImportDept: { type: String, default: 'LAC' },
    preview: { type: Object, default: () => ({}) },
})
const previewForm = useForm({
    excel_file: null,
    doc_type_mode: props.preview?.options?.doc_type_mode || 'AUTO',
    default_dept: props.preview?.options?.default_dept || props.defaultImportDept || 'LAC',
    status_mode: props.preview?.options?.status_mode || 'AUTO',
})
const selectedFile = ref(null)
const pickFile = (event) => {
    selectedFile.value = event.target.files?.[0] || null
    previewForm.excel_file = selectedFile.value
}
const submitPreview = () => previewForm.post('/import/preview', { forceFormData: true, preserveScroll: true })
const clearPreview = () => router.post('/import/clear-preview', {}, { preserveScroll: true })

const rows = computed(() => props.preview?.rows || [])
const selected = reactive({})
const rowDocType = reactive({})
const rowDept = reactive({})
const rowCompany = reactive({})
const rowStatus = reactive({})
const initRowControls = () => {
    rows.value.forEach((row, idx) => {
        selected[idx] = selected[idx] !== undefined ? selected[idx] : true
        rowDocType[idx] = rowDocType[idx] || row.doc_type || 'COOPERATION'
        rowDept[idx] = rowDept[idx] || row.department || props.defaultImportDept || 'LAC'
        rowCompany[idx] = rowCompany[idx] || row.company_name || ''
        rowStatus[idx] = rowStatus[idx] || row.status_proses || 'PENGAJUAN'
    })
}
initRowControls()

const duplicateMode = ref('skip')
const allChecked = computed({
    get: () => rows.value.length > 0 && rows.value.every((_, idx) => selected[idx]),
    set: (checked) => rows.value.forEach((_, idx) => { selected[idx] = checked }),
})
const confirmImport = () => {
    const selectedRows = []
    const docTypes = {}
    const depts = {}
    const companies = {}
    const statuses = {}
    rows.value.forEach((_, idx) => {
        if (!selected[idx]) return
        selectedRows.push(idx)
        docTypes[idx] = rowDocType[idx]
        depts[idx] = rowDept[idx]
        companies[idx] = rowCompany[idx]
        statuses[idx] = rowStatus[idx]
    })
    if (!selectedRows.length) {
        window.alert('Select at least one row to import.')
        return
    }
    router.post('/import/confirm', {
        selected_rows: selectedRows,
        row_doc_type: docTypes,
        row_department: depts,
        row_company: companies,
        row_status: statuses,
        duplicate_mode: duplicateMode.value,
    }, { preserveScroll: true })
}
const badgeText = (row) => row.expiry_short_label || row.expiry_info?.short_label || ''
</script>

<template>
    <Head title="Import Excel" />
    <div class="space-y-4">
        <div>
            <h1 class="text-2xl font-semibold">Import Excel</h1>
            <p class="text-sm text-muted-foreground">Upload an Excel file to preview and import legal documents.</p>
        </div>

        <div class="card">
            <div class="card-header"><h2 class="card-title">Download Template</h2></div>
            <div class="card-content flex flex-wrap gap-2">
                <a href="/import?download_template=ALL" class="btn" data-variant="outline" data-size="sm">All Templates</a>
                <a href="/import?download_template=COOPERATION" class="btn" data-variant="outline" data-size="sm">Cooperation</a>
                <a href="/import?download_template=COMPANY" class="btn" data-variant="outline" data-size="sm">Company Document</a>
                <a href="/import?download_template=PRINCIPAL" class="btn" data-variant="outline" data-size="sm">Principal Document</a>
                <a href="/import?download_template=DRAFTING_REVIEW" class="btn" data-variant="outline" data-size="sm">Drafting / Review Log</a>
            </div>
        </div>

        <form class="card" @submit.prevent="submitPreview">
            <div class="card-header"><h2 class="card-title">Upload Excel File</h2></div>
            <div class="card-content grid gap-4 md:grid-cols-2">
                <div class="space-y-1 md:col-span-2">
                    <label class="label" for="excel_file">Excel / CSV File (.xlsx / .csv) <span class="text-destructive">*</span></label>
                    <input id="excel_file" type="file" class="input w-full" accept=".xlsx,.csv" required @change="pickFile" />
                </div>
                <div class="space-y-1">
                    <label class="label">Document Type Mode</label>
                    <select v-model="previewForm.doc_type_mode" class="select w-full">
                        <option value="AUTO">Auto-Detect from Excel (Recommended)</option>
                        <option value="COOPERATION">Force: COOPERATION AGREEMENT</option>
                        <option value="COMPANY">Force: ORIGINAL COMPANY DOC</option>
                        <option value="PRINCIPAL">Force: PRINCIPAL DOCUMENT</option>
                        <option value="DRAFTING_REVIEW">Force: DRAFTING / REVIEW LOG</option>
                    </select>
                </div>
                <div class="space-y-1">
                    <label class="label">Default Department</label>
                    <select v-model="previewForm.default_dept" class="select w-full">
                        <option v-for="d in importDepts" :key="d.kode_dept" :value="d.kode_dept">{{ d.kode_dept }} - {{ d.nama_dept }}</option>
                    </select>
                </div>
                <div class="space-y-1">
                    <label class="label">Status Mode</label>
                    <select v-model="previewForm.status_mode" class="select w-full">
                        <option value="AUTO">Auto-Detect from Excel &amp; Content</option>
                        <option value="PENGAJUAN">Force: Submission</option>
                        <option value="BERJALAN">Force: On Process (In Progress)</option>
                        <option value="SELESAI">Force: Completed</option>
                        <option value="CANCELED">Force: Canceled</option>
                    </select>
                </div>
                <div class="flex items-end">
                    <button type="submit" class="btn" :disabled="previewForm.processing">Preview Import</button>
                </div>
            </div>
        </form>

        <div v-if="rows.length" class="card overflow-x-auto">
            <div class="card-header flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="card-title">Import Preview</h2>
                    <p class="text-xs text-muted-foreground">
                        File: {{ preview.filename || 'Excel File' }} · {{ rows.length }} row(s)
                        <span v-if="preview.skipped?.length"> · {{ preview.skipped.length }} skipped</span>
                    </p>
                </div>
                <button type="button" class="btn" data-variant="outline" data-size="sm" @click="clearPreview">Clear Preview</button>
            </div>
            <div class="card-content space-y-3 p-4">
                <div class="flex flex-wrap items-center gap-3">
                    <label class="text-sm">Duplicates:</label>
                    <select v-model="duplicateMode" class="select">
                        <option value="skip">Skip Existing Duplicates</option>
                        <option value="update">Update Existing Duplicates</option>
                        <option value="insert">Insert as New</option>
                    </select>
                    <span class="text-xs text-muted-foreground">Selected: {{ rows.filter((_, i) => selected[i]).length }} / {{ rows.length }}</span>
                </div>
                <table class="table w-full text-xs">
                    <thead>
                        <tr class="border-b text-left">
                            <th class="p-2"><input v-model="allChecked" type="checkbox" aria-label="Select all rows" /></th>
                            <th class="p-2">Row</th>
                            <th class="p-2">Type</th>
                            <th class="p-2">Department</th>
                            <th class="p-2">Company</th>
                            <th class="p-2">Document</th>
                            <th class="p-2">Expiry</th>
                            <th class="p-2">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(row, idx) in rows" :key="idx" class="border-b align-top" :class="row.row_class">
                            <td class="p-2"><input v-model="selected[idx]" type="checkbox" /></td>
                            <td class="p-2">#{{ row.source_row ?? (idx + 1) }}<div class="text-muted-foreground">{{ row.source_sheet }}</div></td>
                            <td class="p-2">
                                <select v-model="rowDocType[idx]" class="select w-full">
                                    <option value="COOPERATION">COOPERATION</option>
                                    <option value="COMPANY">COMPANY</option>
                                    <option value="PRINCIPAL">PRINCIPAL</option>
                                    <option value="DRAFTING_REVIEW">DRAFTING LOG</option>
                                </select>
                            </td>
                            <td class="p-2">
                                <select v-model="rowDept[idx]" class="select w-full">
                                    <option v-for="d in importDepts" :key="d.kode_dept" :value="d.kode_dept">{{ d.kode_dept }}</option>
                                    <option v-if="!importDepts.some(d => d.kode_dept === rowDept[idx])" :value="rowDept[idx]">{{ rowDept[idx] }}</option>
                                </select>
                            </td>
                            <td class="p-2">
                                <select v-model="rowCompany[idx]" class="select w-full">
                                    <option value="">--</option>
                                    <option v-for="c in ['Medquest Jaya Global', 'Medquest Mitra Global', 'Medquest Mitra Indonesia']" :key="c" :value="c">{{ c }}</option>
                                    <option v-if="rowCompany[idx] && !['Medquest Jaya Global', 'Medquest Mitra Global', 'Medquest Mitra Indonesia'].includes(rowCompany[idx])" :value="rowCompany[idx]">{{ rowCompany[idx] }}</option>
                                </select>
                            </td>
                            <td class="p-2">
                                <div class="font-semibold">{{ row.document_number }}</div>
                                <div>{{ row.document_title }}</div>
                                <div class="text-muted-foreground">{{ row.customer }}</div>
                                <span v-if="row.duplicate_id" class="badge" data-variant="destructive">Already in DB (#{{ row.duplicate_id }})</span>
                            </td>
                            <td class="p-2">
                                <div>{{ row.expiry_date }}</div>
                                <span>{{ badgeText(row) }}</span>
                                <div v-if="row.date_warnings?.length" class="text-destructive">{{ row.date_warnings.join('; ') }}</div>
                            </td>
                            <td class="p-2">
                                <select v-model="rowStatus[idx]" class="select w-full">
                                    <option value="PENGAJUAN">PENGAJUAN</option>
                                    <option value="BERJALAN">BERJALAN</option>
                                    <option value="SELESAI">SELESAI</option>
                                    <option value="CANCELED">CANCELED</option>
                                </select>
                            </td>
                        </tr>
                    </tbody>
                </table>
                <div class="flex justify-end">
                    <button type="button" class="btn" @click="confirmImport">Confirm Import</button>
                </div>
            </div>
        </div>
    </div>
</template>
