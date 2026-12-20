<script setup>
import { Head, Link } from '@inertiajs/vue3'
import { Button } from '@/Components/ui/button'
import { Card, CardContent } from '@/Components/ui/card'

defineProps({
    pendingInfo: { type: Object, default: null },
})
</script>

<template>
    <Head title="Registration Pending" />
    <Card class="mx-auto w-full max-w-md">
        <CardContent class="space-y-4">
            <h1 class="text-xl font-semibold">Account Registration Received</h1>
            <p class="text-sm text-muted-foreground">
                Your account is waiting for Superadmin approval. You will be able to sign in once approved.
            </p>
            <dl v-if="pendingInfo" class="space-y-2 rounded-md border p-3 text-sm">
                <div class="flex justify-between gap-4"><dt class="text-muted-foreground">Name</dt><dd class="font-medium">{{ pendingInfo.nama_lengkap }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-muted-foreground">User Code</dt><dd class="font-medium">{{ pendingInfo.kode_singkatan }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-muted-foreground">Department</dt><dd class="font-medium">{{ pendingInfo.departemen }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-muted-foreground">Email</dt><dd class="font-medium">{{ pendingInfo.email }}</dd></div>
            </dl>
            <Button as-child variant="outline" class="w-full">
                <Link href="/login">Back to Sign In</Link>
            </Button>
        </CardContent>
    </Card>
</template>
