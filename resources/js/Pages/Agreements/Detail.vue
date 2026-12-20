<script setup>
import { computed, reactive, ref } from 'vue'
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import HistoryTimeline from '../../Components/agreements/HistoryTimeline.vue'
import FileField from '../../Components/agreements/FileField.vue'
import DraftingFields from '../../Components/agreements/DraftingFields.vue'
import { Badge } from '@/Components/ui/badge'
import { Button } from '@/Components/ui/button'
import {
    Card,
    CardContent,
    CardHeader,
    CardTitle,
} from '@/Components/ui/card'
import { Input } from '@/Components/ui/input'
import { NativeSelect, NativeSelectOption } from '@/Components/ui/native-select'
import { Textarea } from '@/Components/ui/textarea'

const props = defineProps({
    id: { type: Number, required: true },
    uuid: { type: String, default: '' },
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
const permissions = computed(() => page.props.permissions || {})
const canFillDocumentNumber = computed(() => !!permissions.value.canFillDocumentNumber)
const statusChoices = computed(() => props.docType === 'DRAFTING_REVIEW' ? ['PENGAJUAN', 'BERJALAN', 'SELESAI', 'CANCELED'] : ['PENGAJUAN', 'BERJALAN', 'SELESAI'])

const statusForm = reactive({ status_proses: props.agr?.status_proses || 'PENGAJUAN', tanggal_selesai: props.tanggalSelesaiInput || '', catatan_status: '' })
const docNoForm = reactive({ document_number: props.agr?.document_number || props.suggestedChildDocNo || '' })
const noteForm = reactive({ catatan_baru: '', tanggal_input: '', new_expiry_date: '' })
const fileInput = ref(null)

const docUuid = computed(() => props.uuid || props.agr?.uuid || props.id)
const saveStatus = () => router.post(`/agreements/${docUuid.value}/status`, { ...statusForm }, { preserveScroll: true })
const saveDocNo = () => router.post(`/agreements/${docUuid.value}/document-number`, { document_number: docNoForm.document_number }, { preserveScroll: true })
const saveNote = () => router.post(`/agreements/${docUuid.value}/notes`, { ...noteForm }, { preserveScroll: true })
const upload = (file) => {
    if (!file) return
    router.post(`/agreements/${docUuid.value}/file`, { file_dokumen: file }, { forceFormData: true, preserveScroll: true })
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
                <Button as-child variant="outline">
                    <Link :href="backUrl || '/agreements'">Back</Link>
                </Button>
                <Button as-child variant="outline">
                    <Link :href="`/edit/${docUuid}`">Edit</Link>
                </Button>
                <Button type="button" variant="outline" @click="printPage">Print</Button>
            </div>
        </div>

        <Card>
            <CardHeader>
                <CardTitle>Document Detail</CardTitle>
            </CardHeader>
            <CardContent class="grid gap-4 md:grid-cols-2">
                <div><div class="text-xs text-muted-foreground">Document Type</div><div class="font-medium">{{ typeMeta?.label || docType }}</div></div>
                <div><div class="text-xs text-muted-foreground">Status</div><div><Badge variant="outline" :class="statusMeta?.badge_class">{{ statusMeta?.label || agr.status_proses }}</Badge></div></div>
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
                <div v-if="parentAgreement" class="md:col-span-2"><div class="text-xs text-muted-foreground">Parent Agreement</div><Link :href="`/detail/${parentAgreement.uuid || parentAgreement.id}`" class="underline">{{ parentAgreement.document_number || parentAgreement.id }}</Link></div>
            </CardContent>
        </Card>

        <Card v-if="docType === 'DRAFTING_REVIEW'">
            <CardHeader>
                <CardTitle>Drafting / Review Log</CardTitle>
            </CardHeader>
            <CardContent>
                <DraftingFields :agr="agr" :fields="draftFields" />
            </CardContent>
        </Card>

        <Card class="print:hidden">
            <CardHeader>
                <CardTitle>Actions</CardTitle>
            </CardHeader>
            <CardContent class="grid gap-4 md:grid-cols-2">
                <form class="space-y-2" @submit.prevent="saveStatus">
                    <div class="text-sm font-medium">Update Process Status</div>
                    <NativeSelect v-model="statusForm.status_proses" class="w-full">
                        <NativeSelectOption v-for="s in statusChoices" :key="s" :value="s">{{ s }}</NativeSelectOption>
                    </NativeSelect>
                    <Input v-model="statusForm.tanggal_selesai" class="w-full" placeholder="Tanggal selesai (dd/mm/yyyy)" />
                    <Textarea v-model="statusForm.catatan_status" class="w-full" rows="2" placeholder="Status note" />
                    <Button type="submit">Update Status</Button>
                </form>
                <div class="space-y-4">
                    <form v-if="canFillDocumentNumber" class="space-y-2" @submit.prevent="saveDocNo">
                        <div class="text-sm font-medium">Fill Document Number</div>
                        <Input v-model="docNoForm.document_number" class="w-full" required />
                        <Button type="submit">Save Document Number</Button>
                    </form>
                    <form class="space-y-2" @submit.prevent="saveNote">
                        <div class="text-sm font-medium">Add Note</div>
                        <Textarea v-model="noteForm.catatan_baru" class="w-full" rows="2" required />
                        <div class="grid gap-2 sm:grid-cols-2">
                            <Input v-model="noteForm.tanggal_input" class="w-full" placeholder="dd/mm/yyyy" />
                            <Input v-model="noteForm.new_expiry_date" class="w-full" placeholder="New expiry (optional)" />
                        </div>
                        <Button type="submit">Save Note</Button>
                    </form>
                    <div class="space-y-2">
                        <div class="text-sm font-medium">Upload Document File</div>
                        <FileField @selected="upload" />
                    </div>
                </div>
            </CardContent>
        </Card>

        <Card>
            <CardHeader>
                <CardTitle>History</CardTitle>
            </CardHeader>
            <CardContent class="overflow-x-auto">
                <HistoryTimeline :histories="histories" />
            </CardContent>
        </Card>
    </div>
</template>
