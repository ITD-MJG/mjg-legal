<script setup>
import { computed, reactive, ref, watch } from 'vue'
import { router, useForm, usePage } from '@inertiajs/vue3'
import { Button } from '@/Components/ui/button'
import { Card, CardContent, CardHeader, CardTitle } from '@/Components/ui/card'
import { Checkbox } from '@/Components/ui/checkbox'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import { NativeSelect, NativeSelectOption } from '@/Components/ui/native-select'
import { Textarea } from '@/Components/ui/textarea'

const props = defineProps({
    mode: { type: String, default: 'create' },
    method: { type: String, default: 'post' },
    action: { type: String, required: true },
    departments: { type: Array, default: () => [] },
    allowedDocTypes: { type: Array, default: () => [] },
    companyOptions: { type: Array, default: () => [] },
    nextNums: { type: Object, default: () => ({}) },
    selectedDocType: { type: String, default: '' },
    preselectedDept: { type: String, default: '' },
    draftingParents: { type: Array, default: () => [] },
    agr: { type: Object, default: () => ({}) },
    docType: { type: String, default: '' },
    isExpNa: { type: Boolean, default: false },
    suggestedChildDocNo: { type: String, default: '' },
})

const page = usePage()
const permissions = computed(() => page.props.permissions || {})
const canManageDepartments = computed(() => !!permissions.value.canManageDepartments)
const canFillDocumentNumber = computed(() => !!permissions.value.canFillDocumentNumber)
const isEdit = computed(() => props.mode === 'edit')
const today = new Date()
const pad = (n) => String(n).padStart(2, '0')
const todayStr = `${pad(today.getDate())}/${pad(today.getMonth() + 1)}/${today.getFullYear()}`

const docTypeLabels = {
    COOPERATION: '1. COOPERATION AGREEMENT',
    COMPANY: '2. ORIGINAL COMPANY DOC',
    PRINCIPAL: '3. PRINCIPAL DOCUMENT',
    DRAFTING_REVIEW: '4. DRAFTING / REVIEW LOG (EXCLUSIVE)',
}
const labelForDocType = (type) => docTypeLabels[type] || type

const initialDocType = isEdit.value ? (props.docType || props.agr?.doc_type || '') : (props.selectedDocType || props.allowedDocTypes[0] || 'COOPERATION')
const initialDept = isEdit.value ? (props.agr?.department || '') : (props.preselectedDept || props.departments[0]?.kode_dept || '')
const naFields = [
    'requested_date', 'review_sent_1', 'review_received_1', 'review_sent_2', 'review_received_2',
    'approval_print_date', 'approval_signed_mjg_date', 'approval_sent_date', 'archived_lac_date',
]

const form = useForm({
    doc_type: initialDocType,
    department: initialDept,
    custom_dept: '',
    no_urut_dokumen: isEdit.value ? (props.agr?.no_urut_dokumen ?? '') : (props.nextNums?.[initialDocType] ?? ''),
    tanggal_input: todayStr,
    status_proses: props.agr?.status_proses || 'PENGAJUAN',
    tanggal_selesai: props.agr?.tanggal_selesai_input || '',
    company_name: props.agr?.company_name || '',
    custom_company: '',
    document_title: props.agr?.document_title || '',
    document_number: props.agr?.document_number || '',
    issued_by: props.agr?.issued_by || '',
    principal_name: props.agr?.principal_name || '',
    customer: props.agr?.customer || '',
    product_description: props.agr?.product_description || '',
    serial_number: props.agr?.serial_number || 'N/A',
    effective_date: isEdit.value ? (props.agr?.effective_date_input || '') : todayStr,
    expiry_date: isEdit.value ? (props.agr?.expiry_date_input || '') : '',
    prefix_date_note: false,
    note: props.agr?.note || '',
    created_by_log: props.agr?.created_by_log || '',
    append_my_stamp: false,
    parent_agreement_id: props.agr?.parent_agreement_id || '',
    form_of_agreement: props.agr?.form_of_agreement || '',
    file_dokumen: null,
})
naFields.forEach((field) => { form[field] = props.agr?.[field] || '' })

const na = reactive({
    effective_date: Boolean(props.agr?.effective_date_na),
    expiry_date: props.isExpNa ? true : Boolean(props.agr?.expiry_date_na),
})
naFields.forEach((field) => { na[`${field}_na`] = props.agr?.[field] === 'N/A' })

const selectedType = computed(() => form.doc_type)
const isDrafting = computed(() => selectedType.value === 'DRAFTING_REVIEW')
const statusOptions = computed(() => isDrafting.value
    ? ['PENGAJUAN', 'BERJALAN', 'SELESAI', 'CANCELED']
    : ['PENGAJUAN', 'BERJALAN', 'SELESAI'])
const departments = computed(() => props.departments || [])
const companyOptions = computed(() => props.companyOptions || [])
const parents = computed(() => props.draftingParents || [])

watch(() => form.doc_type, (newType, oldType) => {
    if (!isEdit.value && newType !== oldType) {
        const next = props.nextNums?.[newType]
        if (next !== undefined) form.no_urut_dokumen = next
    }
    if (newType !== 'DRAFTING_REVIEW') {
        if (form.status_proses === 'CANCELED') form.status_proses = 'PENGAJUAN'
    }
})

const pickFile = (event) => {
    form.file_dokumen = event.target.files?.[0] || null
}

const submit = () => {
    form
        .transform((data) => {
            const payload = { ...data }
            delete payload.effective_date_na
            delete payload.expiry_date_na
            if (na.effective_date) payload.effective_date_na = '1'
            if (na.expiry_date) payload.expiry_date_na = '1'
            if (na.effective_date) payload.effective_date = ''
            if (na.expiry_date) payload.expiry_date = ''
            naFields.forEach((field) => {
                delete payload[`${field}_na`]
                if (na[`${field}_na`]) {
                    payload[`${field}_na`] = '1'
                    payload[field] = ''
                }
            })
            if (payload.prefix_date_note) payload.prefix_date_note = '1'
            else delete payload.prefix_date_note
            if (payload.append_my_stamp) payload.append_my_stamp = '1'
            else delete payload.append_my_stamp
            if (!payload.custom_dept) delete payload.custom_dept
            if (!payload.custom_company) delete payload.custom_company
            if (!payload.file_dokumen) delete payload.file_dokumen
            if (!isDrafting.value) {
                delete payload.parent_agreement_id
                delete payload.form_of_agreement
                naFields.forEach((field) => {
                    delete payload[field]
                    delete payload[`${field}_na`]
                })
            }
            if (payload.status_proses !== 'SELESAI') payload.tanggal_selesai = ''
            return payload
        })

    const options = { forceFormData: true, preserveScroll: true }
    if (props.method === 'patch') form.patch(props.action, options)
    else form.post(props.action, options)
}
</script>

<template>
    <form class="space-y-6" @submit.prevent="submit">
        <Card>
            <CardHeader><CardTitle>Document Information</CardTitle></CardHeader>
            <CardContent class="grid gap-4 md:grid-cols-2">
                <div class="space-y-1">
                    <Label for="doc_type">Document Type <span class="text-destructive">*</span></Label>
                    <NativeSelect v-if="!isEdit" id="doc_type" v-model="form.doc_type" class="w-full" required>
                        <NativeSelectOption v-for="type in allowedDocTypes" :key="type" :value="type">{{ labelForDocType(type) }}</NativeSelectOption>
                    </NativeSelect>
                    <div v-else class="flex h-8 w-full items-center rounded-lg border border-input bg-transparent px-2.5 py-1 text-base md:text-sm">{{ labelForDocType(form.doc_type) }}</div>
                </div>
                <div class="space-y-1">
                    <Label for="department">Department <span class="text-destructive">*</span></Label>
                    <NativeSelect id="department" v-model="form.department" class="w-full" required>
                        <NativeSelectOption value="">-- Select Department --</NativeSelectOption>
                        <NativeSelectOption v-for="dept in departments" :key="dept.kode_dept" :value="dept.kode_dept">{{ dept.kode_dept }} - {{ dept.nama_dept }}</NativeSelectOption>
                        <NativeSelectOption v-if="canManageDepartments" value="OTHER">+ Add Another Department...</NativeSelectOption>
                    </NativeSelect>
                    <Input v-if="form.department === 'OTHER' && canManageDepartments" v-model="form.custom_dept" type="text" class="w-full" placeholder="New department code/name" required />
                </div>
                <div class="space-y-1">
                    <Label for="no_urut_dokumen">No. Urut Dokumen <span class="text-destructive">*</span></Label>
                    <Input id="no_urut_dokumen" v-model="form.no_urut_dokumen" type="number" class="w-full" required />
                </div>
                <div v-if="!isEdit" class="space-y-1">
                    <Label for="tanggal_input">Tanggal Input</Label>
                    <Input id="tanggal_input" v-model="form.tanggal_input" type="text" class="w-full" placeholder="dd/mm/yyyy" />
                </div>
                <div class="space-y-1">
                    <Label>Status <span class="text-destructive">*</span></Label>
                    <div class="flex flex-wrap gap-3 pt-2">
                        <label v-for="status in statusOptions" :key="status" class="flex items-center gap-2 text-sm">
                            <input v-model="form.status_proses" type="radio" :value="status" name="status_proses" /> {{ status }}
                        </label>
                    </div>
                </div>
                <div v-if="form.status_proses === 'SELESAI'" class="space-y-1">
                    <Label for="tanggal_selesai">Tanggal Selesai</Label>
                    <Input id="tanggal_selesai" v-model="form.tanggal_selesai" type="text" class="w-full" placeholder="dd/mm/yyyy" />
                </div>
                <div class="space-y-1">
                    <Label for="company_name">Company</Label>
                    <NativeSelect id="company_name" v-model="form.company_name" class="w-full">
                        <NativeSelectOption value="">-- Select Company --</NativeSelectOption>
                        <NativeSelectOption v-for="company in companyOptions" :key="company" :value="company">{{ company }}</NativeSelectOption>
                        <NativeSelectOption value="OTHER">+ Other Company...</NativeSelectOption>
                    </NativeSelect>
                    <Input v-if="form.company_name === 'OTHER'" v-model="form.custom_company" type="text" class="w-full" placeholder="Company name" />
                </div>
                <div class="space-y-1 md:col-span-2">
                    <Label for="document_title">Document Title <span class="text-destructive">*</span></Label>
                    <Input id="document_title" v-model="form.document_title" type="text" class="w-full" placeholder="e.g., Deed of Board Appointment / Confidential Disclosure Agreement" required />
                </div>
                <div class="space-y-1">
                    <Label for="document_number">Document Number</Label>
                    <Textarea v-if="isDrafting" id="document_number" v-model="form.document_number" class="w-full" rows="3" :readonly="!canFillDocumentNumber" :placeholder="suggestedChildDocNo || 'Generated after review'" />
                    <Input v-else id="document_number" v-model="form.document_number" type="text" class="w-full" placeholder="N/A" />
                </div>
                <div class="space-y-1">
                    <Label for="issued_by">Issued By</Label>
                    <Input id="issued_by" v-model="form.issued_by" type="text" class="w-full" />
                </div>
                <div class="space-y-1">
                    <Label for="principal_name">Principal Name</Label>
                    <Input id="principal_name" v-model="form.principal_name" type="text" class="w-full" />
                </div>
                <div class="space-y-1">
                    <Label for="customer">Customer</Label>
                    <Input id="customer" v-model="form.customer" type="text" class="w-full" :required="isDrafting" />
                </div>
                <div class="space-y-1 md:col-span-2">
                    <Label for="product_description">Product Description</Label>
                    <Textarea id="product_description" v-model="form.product_description" class="w-full" rows="2" :required="isDrafting" />
                </div>
                <div class="space-y-1">
                    <Label for="serial_number">Serial Number</Label>
                    <Input id="serial_number" v-model="form.serial_number" type="text" class="w-full" />
                </div>
            </CardContent>
        </Card>

        <Card v-if="isDrafting">
            <CardHeader><CardTitle>Drafting / Review Log</CardTitle></CardHeader>
            <CardContent class="grid gap-4 md:grid-cols-2">
                <div class="space-y-1">
                    <Label for="parent_agreement_id">Parent Agreement</Label>
                    <NativeSelect id="parent_agreement_id" v-model="form.parent_agreement_id" class="w-full">
                        <NativeSelectOption value="">-- No Parent --</NativeSelectOption>
                        <NativeSelectOption v-for="parent in parents" :key="parent.id" :value="parent.id">{{ parent.document_number || '(no number)' }} - {{ parent.customer || parent.product_description }}</NativeSelectOption>
                    </NativeSelect>
                </div>
                <div class="space-y-1">
                    <Label for="form_of_agreement">Form of Agreement</Label>
                    <Input id="form_of_agreement" v-model="form.form_of_agreement" type="text" class="w-full" list="formOfAgreementList" />
                    <datalist id="formOfAgreementList">
                        <option value="Perjanjian Kerjasama"></option>
                        <option value="Addendum"></option>
                        <option value="Perjanjian Sewa"></option>
                        <option value="MoU"></option>
                        <option value="NDA"></option>
                        <option value="N/A"></option>
                    </datalist>
                </div>
                <div v-for="field in naFields" :key="field" class="space-y-1">
                    <Label :for="field">{{ field.replaceAll('_', ' ').replace(/\b\w/g, c => c.toUpperCase()) }}</Label>
                    <div class="flex items-center gap-2">
                        <Textarea v-if="['requested_date','archived_lac_date'].includes(field)" :id="field" v-model="form[field]" class="w-full" rows="2" placeholder="dd/mm/yyyy" :disabled="na[`${field}_na`]" />
                        <Input v-else :id="field" v-model="form[field]" type="text" class="w-full" placeholder="dd/mm/yyyy" :disabled="na[`${field}_na`]" />
                        <div class="flex shrink-0 items-center gap-1 text-xs">
                            <Checkbox :id="`${field}_na`" v-model="na[`${field}_na`]" />
                            <Label :for="`${field}_na`" class="text-xs font-normal">N/A</Label>
                        </div>
                    </div>
                </div>
            </CardContent>
        </Card>

        <Card>
            <CardHeader><CardTitle>Validity &amp; Notes</CardTitle></CardHeader>
            <CardContent class="grid gap-4 md:grid-cols-2">
                <div class="space-y-1">
                    <Label for="effective_date">Effective Date</Label>
                    <div class="flex items-center gap-2">
                        <Input id="effective_date" v-model="form.effective_date" type="text" class="w-full" placeholder="dd/mm/yyyy" :disabled="na.effective_date" />
                        <div class="flex shrink-0 items-center gap-1 text-xs">
                            <Checkbox id="effective_date_na" v-model="na.effective_date" />
                            <Label for="effective_date_na" class="text-xs font-normal">N/A</Label>
                        </div>
                    </div>
                </div>
                <div class="space-y-1">
                    <Label for="expiry_date">Expiry Date <span v-if="!isDrafting" class="text-destructive">*</span></Label>
                    <div class="flex items-center gap-2">
                        <Input id="expiry_date" v-model="form.expiry_date" type="text" class="w-full" placeholder="dd/mm/yyyy" :disabled="na.expiry_date" :required="!isDrafting && !na.expiry_date" />
                        <div class="flex shrink-0 items-center gap-1 text-xs">
                            <Checkbox id="expiry_date_na" v-model="na.expiry_date" />
                            <Label for="expiry_date_na" class="text-xs font-normal">N/A</Label>
                        </div>
                    </div>
                </div>
                <div v-if="isEdit" class="space-y-1">
                    <Label for="created_by_log">Created By Log</Label>
                    <Input id="created_by_log" v-model="form.created_by_log" type="text" class="w-full" />
                    <div class="mt-2 flex items-center gap-2 text-sm">
                        <Checkbox id="append_my_stamp" v-model="form.append_my_stamp" />
                        <Label for="append_my_stamp" class="font-normal">Append my stamp</Label>
                    </div>
                </div>
                <div class="space-y-1 md:col-span-2">
                    <Label for="note">Note</Label>
                    <Textarea id="note" v-model="form.note" class="w-full" rows="3" />
                    <div class="mt-2 flex items-center gap-2 text-sm">
                        <Checkbox id="prefix_date_note" v-model="form.prefix_date_note" />
                        <Label for="prefix_date_note" class="font-normal">Add date prefix to note</Label>
                    </div>
                </div>
                <div class="space-y-1">
                    <Label for="file_dokumen">Document File</Label>
                    <Input id="file_dokumen" type="file" class="w-full" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx" @change="pickFile" />
                </div>
            </CardContent>
        </Card>

        <div class="flex items-center justify-end gap-3">
            <Button type="button" variant="outline" @click="router.visit('/agreements')">Cancel</Button>
            <Button type="submit" :disabled="form.processing">{{ isEdit ? 'Update Document' : 'Save Document' }}</Button>
        </div>
    </form>
</template>
