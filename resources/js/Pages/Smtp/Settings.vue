<script setup>
import { reactive } from 'vue'
import { Head, router } from '@inertiajs/vue3'
import { Button } from '@/Components/ui/button'
import { Card, CardContent, CardHeader, CardTitle } from '@/Components/ui/card'
import { Checkbox } from '@/Components/ui/checkbox'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import { NativeSelect, NativeSelectOption } from '@/Components/ui/native-select'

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

        <Card v-if="smtpStatus && Object.keys(smtpStatus).length">
            <CardContent class="p-4 text-sm">
                <span class="font-medium">SMTP Status:</span> {{ smtpStatus.message || smtpStatus.status || (smtpStatus.configured ? 'Configured' : 'Not configured') }}
            </CardContent>
        </Card>

        <form @submit.prevent="save">
            <Card>
                <CardHeader><CardTitle>SMTP Configuration</CardTitle></CardHeader>
                <CardContent class="grid gap-4 md:grid-cols-2">
                    <Label class="flex items-center gap-2 text-sm md:col-span-2">
                        <Checkbox v-model="form.smtp_enabled" />
                        Enable SMTP Email Sending
                    </Label>
                    <div class="space-y-1">
                        <Label for="smtp_host">SMTP Host</Label>
                        <Input id="smtp_host" v-model="form.smtp_host" class="w-full" />
                    </div>
                    <div class="space-y-1">
                        <Label for="smtp_port">SMTP Port</Label>
                        <Input id="smtp_port" v-model="form.smtp_port" type="number" class="w-full" />
                    </div>
                    <div class="space-y-1">
                        <Label for="smtp_encryption">Encryption</Label>
                        <NativeSelect id="smtp_encryption" v-model="form.smtp_encryption" class="w-full">
                            <NativeSelectOption value="tls">TLS</NativeSelectOption>
                            <NativeSelectOption value="ssl">SSL</NativeSelectOption>
                            <NativeSelectOption value="">None</NativeSelectOption>
                        </NativeSelect>
                    </div>
                    <div class="space-y-1">
                        <Label for="smtp_username">SMTP Username</Label>
                        <Input id="smtp_username" v-model="form.smtp_username" class="w-full" />
                    </div>
                    <div class="space-y-1">
                        <Label for="smtp_password">SMTP Password</Label>
                        <Input id="smtp_password" v-model="form.smtp_password" type="password" class="w-full" placeholder="Leave blank to keep existing password" />
                    </div>
                    <div class="space-y-1">
                        <Label for="sender_name">Sender Name</Label>
                        <Input id="sender_name" v-model="form.sender_name" class="w-full" />
                    </div>
                    <div class="space-y-1">
                        <Label for="sender_email">Sender Email</Label>
                        <Input id="sender_email" v-model="form.sender_email" type="email" class="w-full" />
                    </div>
                    <div class="md:col-span-2">
                        <Button type="submit">Save SMTP Settings</Button>
                    </div>
                </CardContent>
            </Card>
        </form>

        <form @submit.prevent="sendTest">
            <Card>
                <CardHeader><CardTitle>Send Test Email</CardTitle></CardHeader>
                <CardContent class="flex flex-wrap items-end gap-3">
                    <div class="min-w-64 flex-1 space-y-1">
                        <Label for="test_to_email">Recipient Email</Label>
                        <Input id="test_to_email" v-model="testForm.test_to_email" type="email" class="w-full" required />
                    </div>
                    <Button type="submit" variant="outline">Send Test Email</Button>
                </CardContent>
            </Card>
        </form>
    </div>
</template>
