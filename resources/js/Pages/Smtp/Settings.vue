<script setup>
import { reactive } from 'vue'
import { Head, router } from '@inertiajs/vue3'

const props = defineProps({
    smtp: { type: Object, default: () => ({}) },
    smtpStatus: { type: Object, default: () => ({}) },
})
const form = reactive({
    smtp_enabled: Boolean(props.smtp?.smtp_enabled),
    smtp_host: props.smtp?.smtp_host || '',
    smtp_port: props.smtp?.smtp_port || 587,
    smtp_encryption: props.smtp?.smtp_encryption || '',
    smtp_username: props.smtp?.smtp_username || '',
    smtp_password: '',
    sender_name: props.smtp?.sender_name || '',
    sender_email: props.smtp?.sender_email || '',
})
const testForm = reactive({ test_to_email: '' })
const save = () => router.post('/smtp-settings/save', { ...form }, { preserveScroll: true })
const sendTest = () => router.post('/smtp-settings/test', { ...testForm }, { preserveScroll: true })
</script>

<template>
    <Head title="Email SMTP Settings" />
    <div class="space-y-4">
        <div>
            <h1 class="text-2xl font-semibold">Email SMTP Settings</h1>
            <p class="text-sm text-muted-foreground">Configure the outgoing mail server for deadline notifications.</p>
        </div>

        <div v-if="smtpStatus && Object.keys(smtpStatus).length" class="card">
            <div class="card-content p-4 text-sm">
                <span class="font-medium">SMTP Status:</span> {{ smtpStatus.message || smtpStatus.status || (smtpStatus.configured ? 'Configured' : 'Not configured') }}
            </div>
        </div>

        <form class="card" @submit.prevent="save">
            <div class="card-header"><h2 class="card-title">SMTP Configuration</h2></div>
            <div class="card-content grid gap-4 md:grid-cols-2">
                <label class="flex items-center gap-2 text-sm md:col-span-2"><input v-model="form.smtp_enabled" type="checkbox" /> Enable SMTP Email Sending</label>
                <div class="space-y-1"><label class="label" for="smtp_host">SMTP Host</label><input id="smtp_host" v-model="form.smtp_host" class="input w-full" /></div>
                <div class="space-y-1"><label class="label" for="smtp_port">SMTP Port</label><input id="smtp_port" v-model="form.smtp_port" type="number" class="input w-full" /></div>
                <div class="space-y-1">
                    <label class="label" for="smtp_encryption">Encryption</label>
                    <select id="smtp_encryption" v-model="form.smtp_encryption" class="select w-full">
                        <option value="tls">TLS</option>
                        <option value="ssl">SSL</option>
                        <option value="">None</option>
                    </select>
                </div>
                <div class="space-y-1"><label class="label" for="smtp_username">SMTP Username</label><input id="smtp_username" v-model="form.smtp_username" class="input w-full" /></div>
                <div class="space-y-1"><label class="label" for="smtp_password">SMTP Password</label><input id="smtp_password" v-model="form.smtp_password" type="password" class="input w-full" placeholder="Leave blank to keep existing password" /></div>
                <div class="space-y-1"><label class="label" for="sender_name">Sender Name</label><input id="sender_name" v-model="form.sender_name" class="input w-full" /></div>
                <div class="space-y-1"><label class="label" for="sender_email">Sender Email</label><input id="sender_email" v-model="form.sender_email" type="email" class="input w-full" /></div>
                <div class="md:col-span-2"><button type="submit" class="btn">Save SMTP Settings</button></div>
            </div>
        </form>

        <form class="card" @submit.prevent="sendTest">
            <div class="card-header"><h2 class="card-title">Send Test Email</h2></div>
            <div class="card-content flex flex-wrap items-end gap-3">
                <div class="min-w-64 flex-1 space-y-1"><label class="label" for="test_to_email">Recipient Email</label><input id="test_to_email" v-model="testForm.test_to_email" type="email" class="input w-full" required /></div>
                <button type="submit" class="btn" data-variant="outline">Send Test Email</button>
            </div>
        </form>
    </div>
</template>
