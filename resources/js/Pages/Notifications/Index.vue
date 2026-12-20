<script setup>
import { computed, reactive, ref } from 'vue'
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import { Alert, AlertDescription } from '@/Components/ui/alert'
import { Badge } from '@/Components/ui/badge'
import { Button } from '@/Components/ui/button'
import { Card, CardContent, CardHeader, CardTitle } from '@/Components/ui/card'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import { NativeSelect, NativeSelectOption } from '@/Components/ui/native-select'
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/Components/ui/table'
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
const toggleRecipient = (recipient) => router.post(`/notifications/recipients/${recipient.uuid}/toggle`, {}, { preserveScroll: true })
const deleteRecipient = (recipient) => {
    if (!window.confirm('Delete this recipient?')) return
    router.post(`/notifications/recipients/${recipient.uuid}/delete`, {}, { preserveScroll: true })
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
                <Button v-if="canRunScan" type="button" variant="outline" @click="runNow">Run Notification Scan Now</Button>
                <Button v-if="canManageSmtp" as-child variant="outline">
                    <Link href="/smtp-settings">Email SMTP Settings</Link>
                </Button>
            </div>
        </div>

        <Alert v-if="smtpStatus && (smtpStatus.ready === false || smtpStatus.enabled === false || smtpStatus.configured === false)" class="border-amber-500/30 bg-amber-500/10 text-amber-700 dark:text-amber-300">
            <AlertDescription>
                <div>SMTP notifications are not fully configured. <Link href="/smtp-settings" class="underline">Open SMTP Settings</Link></div>
            </AlertDescription>
        </Alert>

        <Card class="gap-0 overflow-hidden py-0">
            <CardHeader class="border-b px-4 py-3"><CardTitle>Upcoming Deadlines (H-90 to H-0)</CardTitle></CardHeader>
            <Table class="w-full text-sm">
                <TableHeader>
                    <TableRow class="border-b text-left">
                        <TableHead class="p-2">Document No</TableHead>
                        <TableHead class="p-2">Customer / Title</TableHead>
                        <TableHead class="p-2">Department</TableHead>
                        <TableHead class="p-2">Expiry</TableHead>
                        <TableHead class="p-2">Days Left</TableHead>
                        <TableHead class="p-2">Detail</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow v-for="item in upcomingH" :key="item.id" class="border-b">
                        <TableCell class="p-2 whitespace-normal font-medium">{{ item.document_number || '-' }}</TableCell>
                        <TableCell class="p-2 whitespace-normal">{{ item.customer || item.document_title }}</TableCell>
                        <TableCell class="p-2 whitespace-normal">{{ item.department }}</TableCell>
                        <TableCell class="p-2 whitespace-normal">{{ item.expiry_date }}</TableCell>
                        <TableCell class="p-2"><Badge variant="outline">{{ item.sisa_hari }} days</Badge></TableCell>
                        <TableCell class="p-2"><Link :href="`/documents/${item.uuid}`" class="underline">View</Link></TableCell>
                    </TableRow>
                    <TableRow v-if="!upcomingH.length">
                        <TableCell colspan="6" class="p-6 text-center text-muted-foreground">No upcoming deadlines.</TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </Card>

        <Card>
            <CardHeader><CardTitle>Notification Recipients</CardTitle></CardHeader>
            <CardContent class="space-y-4">
                <form class="grid gap-3 md:grid-cols-4" @submit.prevent="addRecipient">
                    <div class="space-y-1">
                        <Label for="recipient_email" class="text-xs">Email</Label>
                        <Input id="recipient_email" v-model="addForm.email" type="email" class="w-full" required />
                    </div>
                    <div class="space-y-1">
                        <Label for="recipient_label" class="text-xs">Label</Label>
                        <Input id="recipient_label" v-model="addForm.label" type="text" class="w-full" />
                    </div>
                    <div class="space-y-1">
                        <Label for="recipient_department" class="text-xs">Department</Label>
                        <NativeSelect id="recipient_department" v-model="addForm.department" class="w-full">
                            <NativeSelectOption value="">All / None</NativeSelectOption>
                            <NativeSelectOption v-for="d in recipientDepts" :key="d.kode_dept" :value="d.kode_dept">{{ d.kode_dept }} - {{ d.nama_dept }}</NativeSelectOption>
                        </NativeSelect>
                    </div>
                    <div class="flex items-end">
                        <Button type="submit" class="w-full">Add Recipient</Button>
                    </div>
                </form>
                <Table class="w-full text-sm">
                    <TableHeader>
                        <TableRow class="border-b text-left">
                            <TableHead class="p-2">Email</TableHead>
                            <TableHead class="p-2">Label</TableHead>
                            <TableHead class="p-2">Department</TableHead>
                            <TableHead class="p-2">Active</TableHead>
                            <TableHead class="p-2">Actions</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-for="rec in recipients" :key="rec.id" class="border-b">
                            <TableCell class="p-2 whitespace-normal">{{ rec.email }}</TableCell>
                            <TableCell class="p-2 whitespace-normal">{{ rec.label }}</TableCell>
                            <TableCell class="p-2 whitespace-normal">{{ rec.department || '-' }}</TableCell>
                            <TableCell class="p-2 whitespace-normal">{{ rec.is_active ? 'Yes' : 'No' }}</TableCell>
                            <TableCell class="p-2">
                                <div class="flex gap-2">
                                    <Button type="button" variant="outline" size="sm" @click="toggleRecipient(rec)">{{ rec.is_active ? 'Disable' : 'Enable' }}</Button>
                                    <Button type="button" variant="destructive" size="sm" @click="deleteRecipient(rec)">Delete</Button>
                                </div>
                            </TableCell>
                        </TableRow>
                        <TableRow v-if="!recipients.length">
                            <TableCell colspan="5" class="p-4 text-center text-muted-foreground">No recipients.</TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>

        <Card class="gap-0 overflow-hidden py-0">
            <CardHeader class="flex flex-wrap items-center justify-between gap-2 border-b px-4 py-3">
                <CardTitle>Email Logs</CardTitle>
                <Button v-if="canClearAllLogs" type="button" variant="outline" size="sm" @click="clearLogs">Clear Logs</Button>
            </CardHeader>
            <Table class="w-full text-sm">
                <TableHeader>
                    <TableRow class="border-b text-left">
                        <TableHead class="p-2">Sent At</TableHead>
                        <TableHead class="p-2">Document</TableHead>
                        <TableHead class="p-2">Recipient</TableHead>
                        <TableHead class="p-2">Type</TableHead>
                        <TableHead class="p-2">Subject</TableHead>
                        <TableHead class="p-2">Status</TableHead>
                        <TableHead class="p-2">Preview</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow v-for="log in emailLogs" :key="log.id" class="border-b align-top">
                        <TableCell class="p-2 align-top whitespace-normal">{{ log.sent_at || log.created_at }}</TableCell>
                        <TableCell class="p-2 align-top whitespace-normal">
                            <Link :href="`/documents/${log.agreement_uuid || log.agreement_id}`" class="underline">{{ log.document_number || log.agreement_id }}</Link>
                            <div class="text-xs text-muted-foreground">{{ log.customer }}</div>
                        </TableCell>
                        <TableCell class="p-2 align-top whitespace-normal">{{ log.recipient_email }}</TableCell>
                        <TableCell class="p-2 align-top whitespace-normal">{{ log.tipe_notif }}</TableCell>
                        <TableCell class="p-2 align-top whitespace-normal">{{ log.subject }}</TableCell>
                        <TableCell class="p-2 align-top whitespace-normal">{{ log.status_kirim }}</TableCell>
                        <TableCell class="p-2 align-top whitespace-normal">
                            <Button type="button" variant="outline" size="sm" @click="emailPreview = log">Preview</Button>
                        </TableCell>
                    </TableRow>
                    <TableRow v-if="!emailLogs.length">
                        <TableCell colspan="7" class="p-6 text-center text-muted-foreground">No email logs yet.</TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </Card>

        <Modal :open="!!emailPreview" title="Email Preview" @close="emailPreview = null">
            <div class="max-h-[70vh] space-y-2 overflow-auto">
                <div class="text-sm font-medium">{{ emailPreview?.subject }}</div>
                <iframe :srcdoc="previewHtml" class="h-[55vh] w-full rounded border" sandbox="" title="Email preview"></iframe>
            </div>
        </Modal>
    </div>
</template>
