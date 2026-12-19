<script setup>
import { computed, reactive, ref } from 'vue'
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import Modal from '../../Components/Modal.vue'

defineProps({
    upcomingH: { type: Array, default: () => [] },
    emailLogs: { type: Array, default: () => [] },
    recipients: { type: Array, default: () => [] },
    recipientDepts: { type: Array, default: () => [] },
    smtpStatus: { type: Object, default: () => ({}) },
})
const page = usePage()
const permissions = computed(() => page.props.permissions || {})
const canRunScan = computed(() => !!permissions.value.canRunScan)
const canManageSmtp = computed(() => !!permissions.value.canManageSmtp)
const canClearAllLogs = computed(() => !!permissions.value.canClearAllLogs)
const layout = computed(() => page.props.layout || {})

const addForm = reactive({ email: '', label: '', department: '' })
const addRecipient = () => router.post('/notifications/recipients', { ...addForm }, {
    preserveScroll: true,
    onSuccess: () => { addForm.email = ''; addForm.label = ''; addForm.department = '' },
})
const toggleRecipient = (recipient) => router.post(`/notifications/recipients/${recipient.id}/toggle`, {}, { preserveScroll: true })
const deleteRecipient = (recipient) => {
    if (!window.confirm('Delete this recipient?')) return
    router.post(`/notifications/recipients/${recipient.id}/delete`, {}, { preserveScroll: true })
}
const runNow = () => router.post('/notifications/run-now', {}, { preserveScroll: true })
const clearLogs = () => {
    if (!window.confirm('Clear all email logs?')) return
    router.post('/notifications/clear-logs', {}, { preserveScroll: true })
}
const emailPreview = ref(null)
const previewHtml = computed(() => emailPreview.value?.body_html || '')
</script>

<template>
    <Head title="Deadline Monitoring" />
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h1 class="text-2xl font-semibold">Deadline Monitoring</h1>
                <p class="text-sm text-muted-foreground">Documents expiring within 90 days and notification logs.</p>
            </div>
            <div class="flex gap-2">
                <button v-if="canRunScan" type="button" class="btn" data-variant="outline" @click="runNow">Run Notification Scan Now</button>
                <Link v-if="canManageSmtp" href="/smtp-settings" class="btn" data-variant="outline">Email SMTP Settings</Link>
            </div>
        </div>

        <div v-if="smtpStatus && (smtpStatus.ready === false || smtpStatus.enabled === false || smtpStatus.configured === false)" class="alert" data-variant="warning">
            <div>SMTP notifications are not fully configured. <Link href="/smtp-settings" class="underline">Open SMTP Settings</Link></div>
        </div>

        <div class="card overflow-x-auto">
            <div class="card-header"><h2 class="card-title">Upcoming Deadlines (H-90 to H-0)</h2></div>
            <div class="card-content">
                <table class="table w-full text-sm">
                    <thead><tr class="border-b text-left"><th class="p-2">Document No</th><th class="p-2">Customer / Title</th><th class="p-2">Department</th><th class="p-2">Expiry</th><th class="p-2">Days Left</th><th class="p-2">Detail</th></tr></thead>
                    <tbody>
                        <tr v-for="item in upcomingH" :key="item.id" class="border-b">
                            <td class="p-2 font-medium">{{ item.document_number || '-' }}</td>
                            <td class="p-2">{{ item.customer || item.document_title }}</td>
                            <td class="p-2">{{ item.department }}</td>
                            <td class="p-2">{{ item.expiry_date }}</td>
                            <td class="p-2"><span class="badge">{{ item.sisa_hari }} days</span></td>
                            <td class="p-2"><Link :href="`/detail/${item.id}`" class="underline">View</Link></td>
                        </tr>
                        <tr v-if="!upcomingH.length"><td colspan="6" class="p-6 text-center text-muted-foreground">No upcoming deadlines.</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header flex items-center justify-between"><h2 class="card-title">Notification Recipients</h2></div>
            <div class="card-content space-y-4">
                <form class="grid gap-3 md:grid-cols-4" @submit.prevent="addRecipient">
                    <div class="space-y-1"><label class="label text-xs">Email</label><input v-model="addForm.email" type="email" class="input w-full" required /></div>
                    <div class="space-y-1"><label class="label text-xs">Label</label><input v-model="addForm.label" type="text" class="input w-full" /></div>
                    <div class="space-y-1">
                        <label class="label text-xs">Department</label>
                        <select v-model="addForm.department" class="select w-full">
                            <option value="">All / None</option>
                            <option v-for="d in recipientDepts" :key="d.kode_dept" :value="d.kode_dept">{{ d.kode_dept }} - {{ d.nama_dept }}</option>
                        </select>
                    </div>
                    <div class="flex items-end"><button type="submit" class="btn w-full">Add Recipient</button></div>
                </form>
                <table class="table w-full text-sm">
                    <thead><tr class="border-b text-left"><th class="p-2">Email</th><th class="p-2">Label</th><th class="p-2">Department</th><th class="p-2">Active</th><th class="p-2">Actions</th></tr></thead>
                    <tbody>
                        <tr v-for="rec in recipients" :key="rec.id" class="border-b">
                            <td class="p-2">{{ rec.email }}</td>
                            <td class="p-2">{{ rec.label }}</td>
                            <td class="p-2">{{ rec.department || '-' }}</td>
                            <td class="p-2">{{ rec.is_active ? 'Yes' : 'No' }}</td>
                            <td class="p-2 flex gap-2">
                                <button type="button" class="btn" data-variant="outline" data-size="sm" @click="toggleRecipient(rec)">{{ rec.is_active ? 'Disable' : 'Enable' }}</button>
                                <button type="button" class="btn" data-variant="destructive" data-size="sm" @click="deleteRecipient(rec)">Delete</button>
                            </td>
                        </tr>
                        <tr v-if="!recipients.length"><td colspan="5" class="p-4 text-center text-muted-foreground">No recipients.</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card overflow-x-auto">
            <div class="card-header flex items-center justify-between">
                <h2 class="card-title">Email Logs</h2>
                <button v-if="canClearAllLogs" type="button" class="btn" data-variant="outline" data-size="sm" @click="clearLogs">Clear Logs</button>
            </div>
            <div class="card-content">
                <table class="table w-full text-sm">
                    <thead><tr class="border-b text-left"><th class="p-2">Sent At</th><th class="p-2">Document</th><th class="p-2">Recipient</th><th class="p-2">Type</th><th class="p-2">Subject</th><th class="p-2">Status</th><th class="p-2">Preview</th></tr></thead>
                    <tbody>
                        <tr v-for="log in emailLogs" :key="log.id" class="border-b align-top">
                            <td class="p-2">{{ log.sent_at || log.created_at }}</td>
                            <td class="p-2"><Link :href="`/detail/${log.agreement_id}`" class="underline">{{ log.document_number || log.agreement_id }}</Link><div class="text-xs text-muted-foreground">{{ log.customer }}</div></td>
                            <td class="p-2">{{ log.recipient_email }}</td>
                            <td class="p-2">{{ log.tipe_notif }}</td>
                            <td class="p-2">{{ log.subject }}</td>
                            <td class="p-2">{{ log.status_kirim }}</td>
                            <td class="p-2"><button type="button" class="btn" data-variant="outline" data-size="sm" @click="emailPreview = log">Preview</button></td>
                        </tr>
                        <tr v-if="!emailLogs.length"><td colspan="7" class="p-6 text-center text-muted-foreground">No email logs yet.</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <Modal :open="!!emailPreview" title="Email Preview" @close="emailPreview = null">
            <div class="max-h-[70vh] space-y-2 overflow-auto">
                <div class="text-sm font-medium">{{ emailPreview?.subject }}</div>
                <iframe :srcdoc="previewHtml" class="h-[55vh] w-full rounded border" sandbox="" title="Email preview"></iframe>
            </div>
        </Modal>
    </div>
</template>
