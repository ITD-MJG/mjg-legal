<script setup>
import { computed, reactive, ref, watch } from 'vue'
import { router, useForm, usePage } from '@inertiajs/vue3'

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
        <div class="card">
            <div class="card-header"><h2 class="card-title">Document Information</h2></div>
            <div class="card-content grid gap-4 md:grid-cols-2">
                <div class="space-y-1">
                    <label class="label" for="doc_type">Document Type <span class="text-destructive">*</span></label>
                    <select v-if="!isEdit" id="doc_type" v-model="form.doc_type" class="select w-full" required>
                        <option v-for="type in allowedDocTypes" :key="type" :value="type">{{ labelForDocType(type) }}</option>
                    </select>
                    <div v-else class="input flex items-center">{{ labelForDocType(form.doc_type) }}</div>
                </div>
                <div class="space-y-1">
                    <label class="label" for="department">Department <span class="text-destructive">*</span></label>
                    <select id="department" v-model="form.department" class="select w-full" required>
                        <option value="">-- Select Department --</option>
                        <option v-for="dept in departments" :key="dept.kode_dept" :value="dept.kode_dept">{{ dept.kode_dept }} - {{ dept.nama_dept }}</option>
                        <option v-if="canManageDepartments" value="OTHER">+ Add Another Department...</option>
                    </select>
                    <input v-if="form.department === 'OTHER' && canManageDepartments" v-model="form.custom_dept" type="text" class="input w-full" placeholder="New department code/name" required />
                </div>
                <div class="space-y-1">
                    <label class="label" for="no_urut_dokumen">No. Urut Dokumen <span class="text-destructive">*</span></label>
                    <input id="no_urut_dokumen" v-model="form.no_urut_dokumen" type="number" class="input w-full" required />
                </div>
                <div v-if="!isEdit" class="space-y-1">
                    <label class="label" for="tanggal_input">Tanggal Input</label>
                    <input id="tanggal_input" v-model="form.tanggal_input" type="text" class="input w-full" placeholder="dd/mm/yyyy" />
                </div>
                <div class="space-y-1">
                    <label class="label">Status <span class="text-destructive">*</span></label>
                    <div class="flex flex-wrap gap-3 pt-2">
                        <label v-for="status in statusOptions" :key="status" class="flex items-center gap-2 text-sm">
                            <input v-model="form.status_proses" type="radio" :value="status" name="status_proses" /> {{ status }}
                        </label>
                    </div>
                </div>
                <div v-if="form.status_proses === 'SELESAI'" class="space-y-1">
                    <label class="label" for="tanggal_selesai">Tanggal Selesai</label>
                    <input id="tanggal_selesai" v-model="form.tanggal_selesai" type="text" class="input w-full" placeholder="dd/mm/yyyy" />
                </div>
                <div class="space-y-1">
                    <label class="label" for="company_name">Company</label>
                    <select id="company_name" v-model="form.company_name" class="select w-full">
                        <option value="">-- Select Company --</option>
                        <option v-for="company in companyOptions" :key="company" :value="company">{{ company }}</option>
                        <option value="OTHER">+ Other Company...</option>
                    </select>
                    <input v-if="form.company_name === 'OTHER'" v-model="form.custom_company" type="text" class="input w-full" placeholder="Company name" />
                </div>
                <div class="space-y-1 md:col-span-2">
                    <label class="label" for="document_title">Document Title <span class="text-destructive">*</span></label>
                    <input id="document_title" v-model="form.document_title" type="text" class="input w-full" placeholder="e.g., Deed of Board Appointment / Confidential Disclosure Agreement" required />
                </div>
                <div class="space-y-1">
                    <label class="label" for="document_number">Document Number</label>
                    <textarea v-if="isDrafting" id="document_number" v-model="form.document_number" class="textarea w-full" rows="3" :readonly="!canFillDocumentNumber" :placeholder="suggestedChildDocNo || 'Generated after review'"></textarea>
                    <input v-else id="document_number" v-model="form.document_number" type="text" class="input w-full" placeholder="N/A" />
                </div>
                <div class="space-y-1">
                    <label class="label" for="issued_by">Issued By</label>
                    <input id="issued_by" v-model="form.issued_by" type="text" class="input w-full" />
                </div>
                <div class="space-y-1">
                    <label class="label" for="principal_name">Principal Name</label>
                    <input id="principal_name" v-model="form.principal_name" type="text" class="input w-full" />
                </div>
                <div class="space-y-1">
                    <label class="label" for="customer">Customer</label>
                    <input id="customer" v-model="form.customer" type="text" class="input w-full" :required="isDrafting" />
                </div>
                <div class="space-y-1 md:col-span-2">
                    <label class="label" for="product_description">Product Description</label>
                    <textarea id="product_description" v-model="form.product_description" class="textarea w-full" rows="2" :required="isDrafting"></textarea>
                </div>
                <div class="space-y-1">
                    <label class="label" for="serial_number">Serial Number</label>
                    <input id="serial_number" v-model="form.serial_number" type="text" class="input w-full" />
                </div>
            </div>
        </div>

        <div v-if="isDrafting" class="card">
            <div class="card-header"><h2 class="card-title">Drafting / Review Log</h2></div>
            <div class="card-content grid gap-4 md:grid-cols-2">
                <div class="space-y-1">
                    <label class="label" for="parent_agreement_id">Parent Agreement</label>
                    <select id="parent_agreement_id" v-model="form.parent_agreement_id" class="select w-full">
                        <option value="">-- No Parent --</option>
                        <option v-for="parent in parents" :key="parent.id" :value="parent.id">{{ parent.document_number || '(no number)' }} - {{ parent.customer || parent.product_description }}</option>
                    </select>
                </div>
                <div class="space-y-1">
                    <label class="label" for="form_of_agreement">Form of Agreement</label>
                    <input id="form_of_agreement" v-model="form.form_of_agreement" type="text" class="input w-full" list="formOfAgreementList" />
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
                    <label class="label" :for="field">{{ field.replaceAll('_', ' ').replace(/\b\w/g, c => c.toUpperCase()) }}</label>
                    <div class="flex items-center gap-2">
                        <textarea v-if="['requested_date','archived_lac_date'].includes(field)" :id="field" v-model="form[field]" class="textarea w-full" rows="2" placeholder="dd/mm/yyyy" :disabled="na[`${field}_na`]" />
                        <input v-else :id="field" v-model="form[field]" type="text" class="input w-full" placeholder="dd/mm/yyyy" :disabled="na[`${field}_na`]" />
                        <label class="flex shrink-0 items-center gap-1 text-xs"><input v-model="na[`${field}_na`]" type="checkbox" /> N/A</label>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h2 class="card-title">Validity &amp; Notes</h2></div>
            <div class="card-content grid gap-4 md:grid-cols-2">
                <div class="space-y-1">
                    <label class="label" for="effective_date">Effective Date</label>
                    <div class="flex items-center gap-2">
                        <input id="effective_date" v-model="form.effective_date" type="text" class="input w-full" placeholder="dd/mm/yyyy" :disabled="na.effective_date" />
                        <label class="flex shrink-0 items-center gap-1 text-xs"><input v-model="na.effective_date" type="checkbox" /> N/A</label>
                    </div>
                </div>
                <div class="space-y-1">
                    <label class="label" for="expiry_date">Expiry Date <span v-if="!isDrafting" class="text-destructive">*</span></label>
                    <div class="flex items-center gap-2">
                        <input id="expiry_date" v-model="form.expiry_date" type="text" class="input w-full" placeholder="dd/mm/yyyy" :disabled="na.expiry_date" :required="!isDrafting && !na.expiry_date" />
                        <label class="flex shrink-0 items-center gap-1 text-xs"><input v-model="na.expiry_date" type="checkbox" /> N/A</label>
                    </div>
                </div>
                <div v-if="isEdit" class="space-y-1">
                    <label class="label" for="created_by_log">Created By Log</label>
                    <input id="created_by_log" v-model="form.created_by_log" type="text" class="input w-full" />
                    <label class="mt-2 flex items-center gap-2 text-sm"><input v-model="form.append_my_stamp" type="checkbox" /> Append my stamp</label>
                </div>
                <div class="space-y-1 md:col-span-2">
                    <label class="label" for="note">Note</label>
                    <textarea id="note" v-model="form.note" class="textarea w-full" rows="3"></textarea>
                    <label class="mt-2 flex items-center gap-2 text-sm"><input v-model="form.prefix_date_note" type="checkbox" /> Add date prefix to note</label>
                </div>
                <div class="space-y-1">
                    <label class="label" for="file_dokumen">Document File</label>
                    <input id="file_dokumen" type="file" class="input w-full" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx" @change="pickFile" />
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3">
            <button type="button" class="btn" data-variant="outline" @click="router.visit('/agreements')">Cancel</button>
            <button type="submit" class="btn" :disabled="form.processing">{{ isEdit ? 'Update Document' : 'Save Document' }}</button>
        </div>
    </form>
</template>
