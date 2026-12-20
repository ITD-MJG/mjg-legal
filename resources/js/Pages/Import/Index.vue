<script setup>
import { computed, reactive, ref } from 'vue'
import { Head, router, useForm } from '@inertiajs/vue3'
import { Badge } from '@/Components/ui/badge'
import { Button } from '@/Components/ui/button'
import { Card, CardContent, CardHeader, CardTitle } from '@/Components/ui/card'
import { Checkbox } from '@/Components/ui/checkbox'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import { NativeSelect, NativeSelectOption } from '@/Components/ui/native-select'
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/Components/ui/table'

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

        <Card>
            <CardHeader><CardTitle>Download Template</CardTitle></CardHeader>
            <CardContent class="flex flex-wrap gap-2">
                <Button as-child variant="outline" size="sm">
                    <a href="/import?download_template=ALL">All Templates</a>
                </Button>
                <Button as-child variant="outline" size="sm">
                    <a href="/import?download_template=COOPERATION">Cooperation</a>
                </Button>
                <Button as-child variant="outline" size="sm">
                    <a href="/import?download_template=COMPANY">Company Document</a>
                </Button>
                <Button as-child variant="outline" size="sm">
                    <a href="/import?download_template=PRINCIPAL">Principal Document</a>
                </Button>
                <Button as-child variant="outline" size="sm">
                    <a href="/import?download_template=DRAFTING_REVIEW">Drafting / Review Log</a>
                </Button>
            </CardContent>
        </Card>

        <form @submit.prevent="submitPreview">
            <Card>
                <CardHeader><CardTitle>Upload Excel File</CardTitle></CardHeader>
                <CardContent class="grid gap-4 md:grid-cols-2">
                    <div class="space-y-1 md:col-span-2">
                        <Label for="excel_file">Excel / CSV File (.xlsx / .csv) <span class="text-destructive">*</span></Label>
                        <Input id="excel_file" type="file" class="w-full" accept=".xlsx,.csv" required @change="pickFile" />
                    </div>
                    <div class="space-y-1">
                        <Label for="doc_type_mode">Document Type Mode</Label>
                        <NativeSelect id="doc_type_mode" v-model="previewForm.doc_type_mode" class="w-full">
                            <NativeSelectOption value="AUTO">Auto-Detect from Excel (Recommended)</NativeSelectOption>
                            <NativeSelectOption value="COOPERATION">Force: COOPERATION AGREEMENT</NativeSelectOption>
                            <NativeSelectOption value="COMPANY">Force: ORIGINAL COMPANY DOC</NativeSelectOption>
                            <NativeSelectOption value="PRINCIPAL">Force: PRINCIPAL DOCUMENT</NativeSelectOption>
                            <NativeSelectOption value="DRAFTING_REVIEW">Force: DRAFTING / REVIEW LOG</NativeSelectOption>
                        </NativeSelect>
                    </div>
                    <div class="space-y-1">
                        <Label for="default_dept">Default Department</Label>
                        <NativeSelect id="default_dept" v-model="previewForm.default_dept" class="w-full">
                            <NativeSelectOption v-for="d in importDepts" :key="d.kode_dept" :value="d.kode_dept">{{ d.kode_dept }} - {{ d.nama_dept }}</NativeSelectOption>
                        </NativeSelect>
                    </div>
                    <div class="space-y-1">
                        <Label for="status_mode">Status Mode</Label>
                        <NativeSelect id="status_mode" v-model="previewForm.status_mode" class="w-full">
                            <NativeSelectOption value="AUTO">Auto-Detect from Excel &amp; Content</NativeSelectOption>
                            <NativeSelectOption value="PENGAJUAN">Force: Submission</NativeSelectOption>
                            <NativeSelectOption value="BERJALAN">Force: On Process (In Progress)</NativeSelectOption>
                            <NativeSelectOption value="SELESAI">Force: Completed</NativeSelectOption>
                            <NativeSelectOption value="CANCELED">Force: Canceled</NativeSelectOption>
                        </NativeSelect>
                    </div>
                    <div class="flex items-end">
                        <Button type="submit" :disabled="previewForm.processing">Preview Import</Button>
                    </div>
                </CardContent>
            </Card>
        </form>

        <Card v-if="rows.length" class="gap-0 overflow-hidden py-0">
            <CardHeader class="flex flex-wrap items-center justify-between gap-2 border-b px-4 py-3">
                <div>
                    <CardTitle>Import Preview</CardTitle>
                    <p class="text-xs text-muted-foreground">
                        File: {{ preview.filename || 'Excel File' }} · {{ rows.length }} row(s)
                        <span v-if="preview.skipped?.length"> · {{ preview.skipped.length }} skipped</span>
                    </p>
                </div>
                <Button type="button" variant="outline" size="sm" @click="clearPreview">Clear Preview</Button>
            </CardHeader>
            <CardContent class="space-y-3 p-4">
                <div class="flex flex-wrap items-center gap-3">
                    <Label for="duplicate_mode" class="text-sm">Duplicates:</Label>
                    <NativeSelect id="duplicate_mode" v-model="duplicateMode">
                        <NativeSelectOption value="skip">Skip Existing Duplicates</NativeSelectOption>
                        <NativeSelectOption value="update">Update Existing Duplicates</NativeSelectOption>
                        <NativeSelectOption value="insert">Insert as New</NativeSelectOption>
                    </NativeSelect>
                    <span class="text-xs text-muted-foreground">Selected: {{ rows.filter((_, i) => selected[i]).length }} / {{ rows.length }}</span>
                </div>
                <Table class="w-full text-xs">
                    <TableHeader>
                        <TableRow class="border-b text-left">
                            <TableHead class="p-2"><Checkbox v-model="allChecked" aria-label="Select all rows" /></TableHead>
                            <TableHead class="p-2">Row</TableHead>
                            <TableHead class="p-2">Type</TableHead>
                            <TableHead class="p-2">Department</TableHead>
                            <TableHead class="p-2">Company</TableHead>
                            <TableHead class="p-2">Document</TableHead>
                            <TableHead class="p-2">Expiry</TableHead>
                            <TableHead class="p-2">Status</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-for="(row, idx) in rows" :key="idx" class="border-b align-top" :class="row.row_class">
                            <TableCell class="p-2 align-top"><Checkbox v-model="selected[idx]" /></TableCell>
                            <TableCell class="p-2 align-top whitespace-normal">#{{ row.source_row ?? (idx + 1) }}<div class="text-muted-foreground">{{ row.source_sheet }}</div></TableCell>
                            <TableCell class="p-2 align-top whitespace-normal">
                                <NativeSelect v-model="rowDocType[idx]" class="w-full">
                                    <NativeSelectOption value="COOPERATION">COOPERATION</NativeSelectOption>
                                    <NativeSelectOption value="COMPANY">COMPANY</NativeSelectOption>
                                    <NativeSelectOption value="PRINCIPAL">PRINCIPAL</NativeSelectOption>
                                    <NativeSelectOption value="DRAFTING_REVIEW">DRAFTING LOG</NativeSelectOption>
                                </NativeSelect>
                            </TableCell>
                            <TableCell class="p-2 align-top whitespace-normal">
                                <NativeSelect v-model="rowDept[idx]" class="w-full">
                                    <NativeSelectOption v-for="d in importDepts" :key="d.kode_dept" :value="d.kode_dept">{{ d.kode_dept }}</NativeSelectOption>
                                    <NativeSelectOption v-if="!importDepts.some(d => d.kode_dept === rowDept[idx])" :value="rowDept[idx]">{{ rowDept[idx] }}</NativeSelectOption>
                                </NativeSelect>
                            </TableCell>
                            <TableCell class="p-2 align-top whitespace-normal">
                                <NativeSelect v-model="rowCompany[idx]" class="w-full">
                                    <NativeSelectOption value="">--</NativeSelectOption>
                                    <NativeSelectOption v-for="c in ['Medquest Jaya Global', 'Medquest Mitra Global', 'Medquest Mitra Indonesia']" :key="c" :value="c">{{ c }}</NativeSelectOption>
                                    <NativeSelectOption v-if="rowCompany[idx] && !['Medquest Jaya Global', 'Medquest Mitra Global', 'Medquest Mitra Indonesia'].includes(rowCompany[idx])" :value="rowCompany[idx]">{{ rowCompany[idx] }}</NativeSelectOption>
                                </NativeSelect>
                            </TableCell>
                            <TableCell class="p-2 align-top whitespace-normal">
                                <div class="font-semibold">{{ row.document_number }}</div>
                                <div>{{ row.document_title }}</div>
                                <div class="text-muted-foreground">{{ row.customer }}</div>
                                <Badge v-if="row.duplicate_id" variant="destructive">Already in DB (#{{ row.duplicate_id }})</Badge>
                            </TableCell>
                            <TableCell class="p-2 align-top whitespace-normal">
                                <div>{{ row.expiry_date }}</div>
                                <span>{{ badgeText(row) }}</span>
                                <div v-if="row.date_warnings?.length" class="text-destructive">{{ row.date_warnings.join('; ') }}</div>
                            </TableCell>
                            <TableCell class="p-2 align-top whitespace-normal">
                                <NativeSelect v-model="rowStatus[idx]" class="w-full">
                                    <NativeSelectOption value="PENGAJUAN">PENGAJUAN</NativeSelectOption>
                                    <NativeSelectOption value="BERJALAN">BERJALAN</NativeSelectOption>
                                    <NativeSelectOption value="SELESAI">SELESAI</NativeSelectOption>
                                    <NativeSelectOption value="CANCELED">CANCELED</NativeSelectOption>
                                </NativeSelect>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
                <div class="flex justify-end">
                    <Button type="button" @click="confirmImport">Confirm Import</Button>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
