<script setup>
import { computed, reactive, ref } from 'vue'
import { Head, Link, router, usePage } from '@inertiajs/vue3'

const props = defineProps({
    id: { type: Number, required: true },
    agr: { type: Object, default: () => ({}) },
    docType: { type: String, default: '' },
    typeMeta: { type: Object, default: () => ({}) },
    isExpNa: { type: Boolean, default: false },
    expInfo: { type: Object, default: () => ({}) },
    cleanLabel: { type: String, default: '' },
    effFormatted: { type: String, default: '' },
    expFormatted: { type: String, default: '' },
    statusMeta: { type: Object, default: () => ({}) },
    histories: { type: Array, default: () => [] },
    backUrl: { type: String, default: '/agreements' },
    uCode: { type: String, default: '' },
    parentAgreement: { type: Object, default: null },
    suggestedChildDocNo: { type: String, default: '' },
    draftingParents: { type: Array, default: () => [] },
    effectiveInput: { type: String, default: '' },
    expiryInput: { type: String, default: '' },
    tanggalSelesaiInput: { type: String, default: '' },
    createdByLog: { type: String, default: '' },
    note: { type: String, default: '' },
})
const page = usePage()
const authUser = computed(() => page.props.auth?.user || null)
const isSuperadmin = computed(() => authUser.value?.role === 'superadmin')
const statusChoices = computed(() => props.docType === 'DRAFTING_REVIEW' ? ['PENGAJUAN', 'BERJALAN', 'SELESAI', 'CANCELED'] : ['PENGAJUAN', 'BERJALAN', 'SELESAI'])

const statusForm = reactive({ status_proses: props.agr?.status_proses || 'PENGAJUAN', tanggal_selesai: props.tanggalSelesaiInput || '', catatan_status: '' })
const docNoForm = reactive({ document_number: props.agr?.document_number || props.suggestedChildDocNo || '' })
const noteForm = reactive({ catatan_baru: '', tanggal_input: '', new_expiry_date: '' })
const fileInput = ref(null)

const postAction = (data) => router.post('/agreements', data, { preserveScroll: true })
const saveStatus = () => postAction({ action: 'update_process_status', agreement_id: props.id, ...statusForm })
const saveDocNo = () => postAction({ action: 'fill_document_number', agreement_id: props.id, document_number: docNoForm.document_number })
const saveNote = () => postAction({ action: 'add_note', agreement_id: props.id, ...noteForm })
const upload = (event) => {
    const file = event.target.files?.[0]
    if (!file) return
    router.post(`/detail/${props.id}/upload`, { file_dokumen: file }, { forceFormData: true, preserveScroll: true })
}
const draftFields = [
    'requested_date', 'review_sent_1', 'review_received_1', 'review_sent_2', 'review_received_2',
    'approval_print_date', 'approval_signed_mjg_date', 'approval_sent_date', 'archived_lac_date',
]
const docLink = computed(() => props.agr?.file_attachment ? `/assets/uploads/${props.agr.file_attachment}` : null)
const printPage = () => window.print()
</script>

<template>
    <Head :title="`Detail ${agr.document_number || ''}`" />
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h1 class="text-2xl font-semibold">{{ agr.document_number || '(No Document Number)' }}</h1>
                <p class="text-sm text-muted-foreground">{{ agr.document_title }}</p>
            </div>
            <div class="flex gap-2 print:hidden">
                <Link :href="backUrl || '/agreements'" class="btn" data-variant="outline">Back</Link>
                <Link :href="`/edit/${id}`" class="btn" data-variant="outline">Edit</Link>
                <button type="button" class="btn" data-variant="outline" @click="printPage">Print</button>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h2 class="card-title">Document Detail</h2></div>
            <div class="card-content grid gap-4 md:grid-cols-2">
                <div><div class="text-xs text-muted-foreground">Document Type</div><div class="font-medium">{{ typeMeta?.label || docType }}</div></div>
                <div><div class="text-xs text-muted-foreground">Status</div><div><span class="badge" :class="statusMeta?.badge_class">{{ statusMeta?.label || agr.status_proses }}</span></div></div>
                <div><div class="text-xs text-muted-foreground">Department</div><div class="font-medium">{{ agr.department }}</div></div>
                <div><div class="text-xs text-muted-foreground">No. Urut Dokumen</div><div class="font-medium">{{ agr.no_urut_dokumen }}</div></div>
                <div><div class="text-xs text-muted-foreground">Company</div><div class="font-medium">{{ agr.company_name }}</div></div>
                <div><div class="text-xs text-muted-foreground">Customer</div><div class="font-medium">{{ agr.customer }}</div></div>
                <div><div class="text-xs text-muted-foreground">Issued By</div><div class="font-medium">{{ agr.issued_by }}</div></div>
                <div><div class="text-xs text-muted-foreground">Principal Name</div><div class="font-medium">{{ agr.principal_name }}</div></div>
                <div class="md:col-span-2"><div class="text-xs text-muted-foreground">Product Description</div><div class="font-medium">{{ agr.product_description }}</div></div>
                <div><div class="text-xs text-muted-foreground">Serial Number</div><div class="font-medium">{{ agr.serial_number }}</div></div>
                <div><div class="text-xs text-muted-foreground">Created By</div><div class="font-medium">{{ agr.creator_name || agr.created_by_code }} <span v-if="agr.creator_email" class="text-xs text-muted-foreground">({{ agr.creator_email }})</span></div></div>
                <div><div class="text-xs text-muted-foreground">Effective Date</div><div class="font-medium">{{ effFormatted }}</div></div>
                <div><div class="text-xs text-muted-foreground">Expiry Date</div><div class="font-medium">{{ expFormatted }}</div><div class="text-xs text-muted-foreground">{{ expInfo?.label || cleanLabel }}</div></div>
                <div><div class="text-xs text-muted-foreground">Tanggal Selesai</div><div class="font-medium">{{ tanggalSelesaiInput || '-' }}</div></div>
                <div><div class="text-xs text-muted-foreground">Created By Log</div><div class="font-medium">{{ createdByLog || agr.created_by_log || '-' }}</div></div>
                <div v-if="note || agr.note" class="md:col-span-2"><div class="text-xs text-muted-foreground">Note</div><div class="whitespace-pre-wrap font-medium">{{ note || agr.note }}</div></div>
                <div v-if="docLink" class="md:col-span-2"><div class="text-xs text-muted-foreground">Attachment</div><a :href="docLink" target="_blank" class="underline">Download File</a></div>
                <div v-if="parentAgreement" class="md:col-span-2"><div class="text-xs text-muted-foreground">Parent Agreement</div><Link :href="`/detail/${parentAgreement.id}`" class="underline">{{ parentAgreement.document_number || parentAgreement.id }}</Link></div>
            </div>
        </div>

        <div v-if="docType === 'DRAFTING_REVIEW'" class="card">
            <div class="card-header"><h2 class="card-title">Drafting / Review Log</h2></div>
            <div class="card-content grid gap-3 md:grid-cols-2">
                <div class="md:col-span-2"><div class="text-xs text-muted-foreground">Form of Agreement</div><div class="font-medium">{{ agr.form_of_agreement || '-' }}</div></div>
                <div v-for="field in draftFields" :key="field">
                    <div class="text-xs text-muted-foreground">{{ field.replaceAll('_', ' ') }}</div>
                    <div class="whitespace-pre-wrap font-medium">{{ agr[field] || '-' }}</div>
                </div>
            </div>
        </div>

        <div class="card print:hidden">
            <div class="card-header"><h2 class="card-title">Actions</h2></div>
            <div class="card-content grid gap-4 md:grid-cols-2">
                <form class="space-y-2" @submit.prevent="saveStatus">
                    <div class="text-sm font-medium">Update Process Status</div>
                    <select v-model="statusForm.status_proses" class="select w-full"><option v-for="s in statusChoices" :key="s" :value="s">{{ s }}</option></select>
                    <input v-model="statusForm.tanggal_selesai" class="input w-full" placeholder="Tanggal selesai (dd/mm/yyyy)" />
                    <textarea v-model="statusForm.catatan_status" class="textarea w-full" rows="2" placeholder="Status note"></textarea>
                    <button type="submit" class="btn">Update Status</button>
                </form>
                <div class="space-y-4">
                    <form v-if="isSuperadmin" class="space-y-2" @submit.prevent="saveDocNo">
                        <div class="text-sm font-medium">Fill Document Number</div>
                        <input v-model="docNoForm.document_number" class="input w-full" required />
                        <button type="submit" class="btn">Save Document Number</button>
                    </form>
                    <form class="space-y-2" @submit.prevent="saveNote">
                        <div class="text-sm font-medium">Add Note</div>
                        <textarea v-model="noteForm.catatan_baru" class="textarea w-full" rows="2" required></textarea>
                        <div class="grid gap-2 sm:grid-cols-2"><input v-model="noteForm.tanggal_input" class="input w-full" placeholder="dd/mm/yyyy" /><input v-model="noteForm.new_expiry_date" class="input w-full" placeholder="New expiry (optional)" /></div>
                        <button type="submit" class="btn">Save Note</button>
                    </form>
                    <div class="space-y-2">
                        <div class="text-sm font-medium">Upload Document File</div>
                        <input ref="fileInput" type="file" class="input w-full" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx" @change="upload" />
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h2 class="card-title">History</h2></div>
            <div class="card-content overflow-x-auto">
                <table class="table w-full text-sm">
                    <thead><tr class="border-b text-left"><th class="p-2">Date</th><th class="p-2">By</th><th class="p-2">Action</th><th class="p-2">Note</th></tr></thead>
                    <tbody>
                        <tr v-for="h in histories" :key="h.id" class="border-b align-top">
                            <td class="p-2">{{ h.tanggal_input || h.created_at }}</td>
                            <td class="p-2">{{ h.kode_singkatan }}</td>
                            <td class="p-2">{{ h.aksi }}</td>
                            <td class="p-2 whitespace-pre-wrap">{{ h.catatan }}</td>
                        </tr>
                        <tr v-if="!histories.length"><td colspan="4" class="p-4 text-center text-muted-foreground">No history yet.</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>
