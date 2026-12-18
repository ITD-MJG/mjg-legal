<script setup>
import { computed, reactive, ref } from 'vue'
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import Modal from '../../Components/Modal.vue'

const props = defineProps({
    filters: { type: Object, default: () => ({}) },
    counts: { type: Object, default: () => ({}) },
    stats: { type: Object, default: () => ({}) },
    agreements: { type: Array, default: () => [] },
    departments: { type: Array, default: () => [] },
    pagination: { type: Object, default: () => ({}) },
})
const page = usePage()
const authUser = computed(() => page.props.auth?.user || null)
const isSuperadmin = computed(() => authUser.value?.role === 'superadmin')

const f = reactive({
    dept: props.filters?.selectedDept || 'ALL',
    company: props.filters?.selectedCompany || 'ALL',
    status: props.filters?.selectedStatus || 'ALL',
    doc_type: props.filters?.selectedDocType || 'ALL',
    proses: props.filters?.selectedProses || 'ALL',
    date_field: props.filters?.selectedDateField || '',
    date_from: props.filters?.dateFrom || '',
    date_to: props.filters?.dateTo || '',
    q: props.filters?.searchQuery || '',
    sort: props.filters?.selectedSort || 'newest',
    pending_doc_no: props.filters?.pendingDocNoOnly ? '1' : '',
})

const queryParams = (overrides = {}) => {
    const merged = { ...f, ...overrides }
    const params = {}
    Object.entries(merged).forEach(([key, value]) => {
        if (value !== '' && value !== null && value !== undefined) params[key] = value
    })
    return params
}
const visit = (overrides = {}) => router.get('/agreements', queryParams(overrides), { preserveState: true, preserveScroll: true })
const applyFilters = () => visit({ p: 1 })
const setProses = (proses) => { f.proses = proses; visit({ proses, p: 1 }) }
const pageHref = (p) => {
    const params = new URLSearchParams(queryParams({ p }))
    return `/agreements?${params.toString()}`
}

const selectedIds = ref([])
const allSelected = computed({
    get: () => props.agreements.length > 0 && selectedIds.value.length === props.agreements.length,
    set: (checked) => { selectedIds.value = checked ? props.agreements.map((r) => r.id) : [] },
})
const bulkDelete = () => {
    if (!selectedIds.value.length || !window.confirm(`Delete ${selectedIds.value.length} selected document(s)?`)) return
    router.post('/agreements', { action: 'bulk_delete', agreement_ids: selectedIds.value }, { preserveScroll: true, onSuccess: () => { selectedIds.value = [] } })
}

const activeModal = ref(null)
const currentRow = ref(null)
const openModal = (name, row = null) => { currentRow.value = row; activeModal.value = name }
const closeModal = () => { activeModal.value = null; currentRow.value = null }

const noteForm = reactive({ catatan_baru: '', tanggal_input: '', new_expiry_date: '' })
const statusForm = reactive({ status_proses: 'BERJALAN', tanggal_selesai: '', catatan_status: '' })
const docNoForm = reactive({ document_number: '' })
const deptForm = reactive({ kode_dept: '', nama_dept: '' })
const draftFields = [
    'requested_date', 'review_sent_1', 'review_received_1', 'review_sent_2', 'review_received_2',
    'approval_print_date', 'approval_signed_mjg_date', 'approval_sent_date', 'archived_lac_date',
]
const draftForm = reactive({})
const draftNa = reactive({})

const openNote = (row) => { noteForm.catatan_baru = ''; noteForm.tanggal_input = ''; noteForm.new_expiry_date = ''; openModal('note', row) }
const openStatus = (row) => { statusForm.status_proses = row.status_proses || 'BERJALAN'; statusForm.tanggal_selesai = row.tanggal_selesai || ''; statusForm.catatan_status = ''; openModal('status', row) }
const openDocNo = (row) => { docNoForm.document_number = row.document_number || row.suggested_child_doc_no || ''; openModal('docno', row) }
const openDraft = (row) => {
    draftFields.forEach((field) => {
        draftForm[field] = row[field] && row[field] !== 'N/A' ? row[field] : ''
        draftNa[field] = row[field] === 'N/A'
    })
    openModal('draft', row)
}

const postAction = (data, options = {}) => router.post('/agreements', data, { preserveScroll: true, onSuccess: () => closeModal(), ...options })
const saveNote = () => postAction({ action: 'add_note', agreement_id: currentRow.value.id, ...noteForm })
const saveStatus = () => postAction({ action: 'update_process_status', agreement_id: currentRow.value.id, ...statusForm })
const saveDocNo = () => postAction({ action: 'fill_document_number', agreement_id: currentRow.value.id, document_number: docNoForm.document_number })
const saveDraft = () => {
    const payload = { action: 'update_drafting_dates', agreement_id: currentRow.value.id }
    draftFields.forEach((field) => {
        if (draftNa[field]) payload[`${field}_na`] = '1'
        else payload[field] = draftForm[field] || ''
    })
    postAction(payload)
}
const saveDept = () => postAction({ action: 'add_department', ...deptForm })
const deleteRow = (row) => {
    if (!window.confirm('Delete this document?')) return
    router.post('/agreements', { action: 'delete', agreement_id: row.id }, { preserveScroll: true })
}
const statusChoices = computed(() => currentRow.value?.doc_type === 'DRAFTING_REVIEW'
    ? ['PENGAJUAN', 'BERJALAN', 'SELESAI', 'CANCELED']
    : ['PENGAJUAN', 'BERJALAN', 'SELESAI'])
</script>

<template>
    <Head title="Agreements Dashboard" />
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h1 class="text-2xl font-semibold">Legal Documents Dashboard</h1>
                <p class="text-sm text-muted-foreground">UDD PMI Kota Surabaya — Legal Document System Monitoring</p>
            </div>
            <div class="flex gap-2">
                <Link href="/create" class="btn">+ Add New Document</Link>
                <button v-if="isSuperadmin" type="button" class="btn" data-variant="outline" @click="openModal('department')">+ Add Department</button>
            </div>
        </div>

        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <button type="button" class="card text-left" :class="{ 'ring-2 ring-primary': f.proses === 'ALL' }" @click="setProses('ALL')">
                <div class="card-content py-4"><div class="text-sm text-muted-foreground">All Submission</div><div class="text-2xl font-semibold">{{ counts.countProsesAll ?? 0 }}</div></div>
            </button>
            <button type="button" class="card text-left" :class="{ 'ring-2 ring-primary': f.proses === 'PENGAJUAN' }" @click="setProses('PENGAJUAN')">
                <div class="card-content py-4"><div class="text-sm text-muted-foreground">Submission</div><div class="text-2xl font-semibold">{{ counts.countPengajuan ?? 0 }}</div></div>
            </button>
            <button type="button" class="card text-left" :class="{ 'ring-2 ring-primary': f.proses === 'BERJALAN' }" @click="setProses('BERJALAN')">
                <div class="card-content py-4"><div class="text-sm text-muted-foreground">In Progress</div><div class="text-2xl font-semibold">{{ counts.countBerjalan ?? 0 }}</div></div>
            </button>
            <button type="button" class="card text-left" :class="{ 'ring-2 ring-primary': f.proses === 'SELESAI' }" @click="setProses('SELESAI')">
                <div class="card-content py-4"><div class="text-sm text-muted-foreground">Completed</div><div class="text-2xl font-semibold">{{ counts.countSelesai ?? 0 }}</div></div>
            </button>
        </div>
        <div v-if="counts.countCanceled > 0" class="text-sm text-muted-foreground">
            Canceled: <button type="button" class="underline" @click="setProses('CANCELED')">{{ counts.countCanceled }}</button>
        </div>

        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div class="card"><div class="card-content py-3"><div class="text-xs text-muted-foreground">Total</div><div class="text-xl font-semibold">{{ stats.statTotal ?? 0 }}</div></div></div>
            <div class="card"><div class="card-content py-3"><div class="text-xs text-muted-foreground">Safe ({{ stats.pctSafe ?? 0 }}%)</div><div class="text-xl font-semibold">{{ stats.statSafe ?? 0 }}</div></div></div>
            <div class="card"><div class="card-content py-3"><div class="text-xs text-muted-foreground">Deadline ({{ stats.pctDeadline ?? 0 }}%)</div><div class="text-xl font-semibold">{{ stats.statDeadline ?? 0 }}</div></div></div>
            <div class="card"><div class="card-content py-3"><div class="text-xs text-muted-foreground">Urgent ({{ stats.pctUrgent ?? 0 }}%) / Expired ({{ stats.pctExpired ?? 0 }}%)</div><div class="text-xl font-semibold">{{ stats.statUrgent ?? 0 }} / {{ stats.statExpired ?? 0 }}</div></div></div>
        </div>

        <form class="card" @submit.prevent="applyFilters">
            <div class="card-content grid gap-3 p-4 md:grid-cols-4 lg:grid-cols-6">
                <div class="space-y-1">
                    <label class="label text-xs">Filter Department:</label>
                    <select v-model="f.dept" class="select w-full"><option value="ALL">All Departments</option><option v-for="d in departments" :key="d.kode_dept" :value="d.kode_dept">{{ d.kode_dept }}</option></select>
                </div>
                <div class="space-y-1">
                    <label class="label text-xs">Document Type</label>
                    <select v-model="f.doc_type" class="select w-full">
                        <option value="ALL">All Types</option>
                        <option value="COOPERATION">Cooperation Agreement</option>
                        <option value="COMPANY">Original Company Doc</option>
                        <option value="PRINCIPAL">Principal Document</option>
                        <option value="DRAFTING_REVIEW">Drafting / Review Log</option>
                    </select>
                </div>
                <div class="space-y-1">
                    <label class="label text-xs">Status</label>
                    <select v-model="f.status" class="select w-full">
                        <option value="ALL">All Status</option>
                        <option value="SAFE">Safe</option>
                        <option value="DEADLINE">Deadline</option>
                        <option value="URGENT">Urgent</option>
                        <option value="EXPIRED">Expired</option>
                    </select>
                </div>
                <div class="space-y-1">
                    <label class="label text-xs">Company</label>
                    <select v-model="f.company" class="select w-full">
                        <option value="ALL">All Companies</option>
                        <option v-for="c in filters.companyOptions || []" :key="c" :value="c">{{ c }}</option>
                    </select>
                </div>
                <div class="space-y-1">
                    <label class="label text-xs">Date Field</label>
                    <select v-model="f.date_field" class="select w-full">
                        <option value="">Any</option>
                        <option value="effective_date">Effective Date</option>
                        <option value="expiry_date">Expiry Date</option>
                        <option value="tanggal_selesai">Tanggal Selesai</option>
                    </select>
                </div>
                <div class="space-y-1">
                    <label class="label text-xs">Sort</label>
                    <select v-model="f.sort" class="select w-full">
                        <option value="newest">Newest</option>
                        <option value="oldest">Oldest</option>
                        <option value="expiry_asc">Expiry Soonest</option>
                        <option value="expiry_desc">Expiry Latest</option>
                        <option value="doc_number">Document Number</option>
                    </select>
                </div>
                <div class="space-y-1"><label class="label text-xs">Date From</label><input v-model="f.date_from" class="input w-full" placeholder="dd/mm/yyyy" /></div>
                <div class="space-y-1"><label class="label text-xs">Date To</label><input v-model="f.date_to" class="input w-full" placeholder="dd/mm/yyyy" /></div>
                <div class="space-y-1 md:col-span-2"><label class="label text-xs">Search</label><input v-model="f.q" type="search" class="input w-full" placeholder="Document no, title, customer..." /></div>
                <label class="flex items-center gap-2 pt-5 text-sm"><input v-model="f.pending_doc_no" type="checkbox" true-value="1" false-value="" /> Pending Doc No Only</label>
                <div class="flex items-end gap-2">
                    <button type="submit" class="btn w-full">Apply Filters</button>
                    <button type="button" class="btn" data-variant="outline" @click="router.get('/agreements')">Reset</button>
                </div>
            </div>
        </form>

        <div class="flex items-center gap-2">
            <button v-if="selectedIds.length" type="button" class="btn" data-variant="destructive" data-size="sm" @click="bulkDelete">Delete Selected ({{ selectedIds.length }})</button>
            <span class="text-xs text-muted-foreground">{{ pagination.total ?? agreements.length }} document(s) · Page {{ pagination.currentPage ?? 1 }} of {{ pagination.totalPages ?? 1 }}</span>
        </div>

        <div class="card overflow-x-auto">
            <table class="table w-full text-sm">
                <thead>
                    <tr class="border-b text-left">
                        <th class="p-3"><input v-model="allSelected" type="checkbox" aria-label="Select all" /></th>
                        <th class="p-3">Document No</th>
                        <th class="p-3">Detail</th>
                        <th class="p-3">Department</th>
                        <th class="p-3">Status</th>
                        <th class="p-3">Effective</th>
                        <th class="p-3">Expiry</th>
                        <th class="p-3">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="row in agreements" :key="row.id" class="border-b align-top" :class="row.row_class">
                        <td class="p-3"><input v-model="selectedIds" type="checkbox" :value="row.id" :aria-label="`Select ${row.id}`" /></td>
                        <td class="p-3">
                            <Link :href="`/detail/${row.id}`" class="font-medium underline-offset-2 hover:underline">{{ row.document_number || '(No Document Number)' }}</Link>
                            <div v-if="row.parent_doc" class="text-xs text-muted-foreground">Parent: {{ row.parent_doc.document_number }}</div>
                            <div v-if="row.is_canceled" class="badge mt-1" data-variant="destructive">Canceled</div>
                        </td>
                        <td class="p-3">
                            <div class="font-medium">{{ row.customer || row.document_title }}</div>
                            <div class="text-xs text-muted-foreground">{{ row.document_title }}</div>
                            <div v-if="row.product_description" class="text-xs text-muted-foreground">Product: {{ row.product_description }}</div>
                            <div v-if="row.issued_by || row.principal_name" class="text-xs text-muted-foreground">Issued By: {{ row.issued_by }} · Principal: {{ row.principal_name }}</div>
                        </td>
                        <td class="p-3">{{ row.department }}</td>
                        <td class="p-3"><span class="badge" :class="row.status_badge_class">{{ row.status_label }}</span></td>
                        <td class="p-3">{{ row.effective_formatted }}</td>
                        <td class="p-3">
                            <div>{{ row.expiry_formatted }}</div>
                            <div class="text-xs text-muted-foreground">{{ row.expiry_info?.label }}</div>
                        </td>
                        <td class="p-3">
                            <div class="flex flex-wrap gap-1">
                                <Link :href="`/edit/${row.id}`" class="btn" data-variant="outline" data-size="sm">Edit</Link>
                                <button type="button" class="btn" data-variant="outline" data-size="sm" @click="openStatus(row)">Status</button>
                                <button type="button" class="btn" data-variant="outline" data-size="sm" @click="openNote(row)">Note</button>
                                <button v-if="row.doc_type === 'DRAFTING_REVIEW'" type="button" class="btn" data-variant="outline" data-size="sm" @click="openDraft(row)">Draft Dates</button>
                                <button v-if="isSuperadmin" type="button" class="btn" data-variant="outline" data-size="sm" @click="openDocNo(row)">Fill Doc No</button>
                                <button type="button" class="btn" data-variant="destructive" data-size="sm" @click="deleteRow(row)">Delete</button>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="!agreements.length"><td colspan="8" class="p-6 text-center text-muted-foreground">No documents found.</td></tr>
                </tbody>
            </table>
        </div>

        <div v-if="(pagination.totalPages || 1) > 1" class="flex flex-wrap gap-1">
            <Link v-for="p in pagination.totalPages" :key="p" :href="pageHref(p)" class="btn" :data-variant="p === pagination.currentPage ? undefined : 'outline'" data-size="sm">{{ p }}</Link>
        </div>

        <Modal :open="activeModal === 'note'" title="Add Note" @close="closeModal">
            <form class="space-y-3" @submit.prevent="saveNote">
                <div class="space-y-1"><label class="label">Note</label><textarea v-model="noteForm.catatan_baru" class="textarea w-full" rows="3" required></textarea></div>
                <div class="grid gap-3 md:grid-cols-2">
                    <div class="space-y-1"><label class="label">Note Date</label><input v-model="noteForm.tanggal_input" class="input w-full" placeholder="dd/mm/yyyy" /></div>
                    <div class="space-y-1"><label class="label">New Expiry Date (optional)</label><input v-model="noteForm.new_expiry_date" class="input w-full" placeholder="dd/mm/yyyy" /></div>
                </div>
                <div class="flex justify-end gap-2"><button type="button" class="btn" data-variant="outline" @click="closeModal">Cancel</button><button type="submit" class="btn">Save Note</button></div>
            </form>
        </Modal>

        <Modal :open="activeModal === 'status'" title="Update Process Status" @close="closeModal">
            <form class="space-y-3" @submit.prevent="saveStatus">
                <div class="space-y-1">
                    <label class="label">Status</label>
                    <select v-model="statusForm.status_proses" class="select w-full" required><option v-for="s in statusChoices" :key="s" :value="s">{{ s }}</option></select>
                </div>
                <div class="space-y-1"><label class="label">Tanggal Selesai</label><input v-model="statusForm.tanggal_selesai" class="input w-full" placeholder="dd/mm/yyyy" /></div>
                <div class="space-y-1"><label class="label">Note</label><textarea v-model="statusForm.catatan_status" class="textarea w-full" rows="2"></textarea></div>
                <div class="flex justify-end gap-2"><button type="button" class="btn" data-variant="outline" @click="closeModal">Cancel</button><button type="submit" class="btn">Update Status</button></div>
            </form>
        </Modal>

        <Modal :open="activeModal === 'docno'" title="Fill Document Number" @close="closeModal">
            <form class="space-y-3" @submit.prevent="saveDocNo">
                <div class="space-y-1"><label class="label">Document Number</label><input v-model="docNoForm.document_number" class="input w-full" required /></div>
                <div class="flex justify-end gap-2"><button type="button" class="btn" data-variant="outline" @click="closeModal">Cancel</button><button type="submit" class="btn">Save Document Number</button></div>
            </form>
        </Modal>

        <Modal :open="activeModal === 'draft'" title="Update Drafting Dates" @close="closeModal">
            <form class="grid gap-3 md:grid-cols-2" @submit.prevent="saveDraft">
                <div v-for="field in draftFields" :key="field" class="space-y-1">
                    <label class="label text-xs">{{ field.replaceAll('_', ' ') }}</label>
                    <div class="flex items-center gap-2">
                        <input v-model="draftForm[field]" class="input w-full" placeholder="dd/mm/yyyy" :disabled="draftNa[field]" />
                        <label class="flex items-center gap-1 text-xs"><input v-model="draftNa[field]" type="checkbox" /> N/A</label>
                    </div>
                </div>
                <div class="flex justify-end gap-2 md:col-span-2"><button type="button" class="btn" data-variant="outline" @click="closeModal">Cancel</button><button type="submit" class="btn">Save Drafting Dates</button></div>
            </form>
        </Modal>

        <Modal :open="activeModal === 'department'" title="Add Department" @close="closeModal">
            <form class="space-y-3" @submit.prevent="saveDept">
                <div class="space-y-1"><label class="label">Department Code</label><input v-model="deptForm.kode_dept" class="input w-full" required /></div>
                <div class="space-y-1"><label class="label">Department Name</label><input v-model="deptForm.nama_dept" class="input w-full" required /></div>
                <div class="flex justify-end gap-2"><button type="button" class="btn" data-variant="outline" @click="closeModal">Cancel</button><button type="submit" class="btn">Save Department</button></div>
            </form>
        </Modal>
    </div>
</template>
