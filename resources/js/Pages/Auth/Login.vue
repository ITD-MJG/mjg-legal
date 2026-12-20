<script setup>
import { Head, useForm } from '@inertiajs/vue3'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'

const form = useForm({ identitas: '', password: '' })
const submit = () => form.post('/login', { onFinish: () => form.reset('password') })
</script>

<template>
    <Head title="Sign In" />
    <div class="space-y-6">
        <div class="space-y-1 text-center">
            <img src="/assets/img/logo_medquest.png" alt="Medquest" class="mx-auto h-14 w-auto" />
            <h1 class="text-xl font-semibold">Legal Document System Monitoring</h1>
            <p class="text-sm text-muted-foreground">Sign in to continue</p>
        </div>
        <form class="space-y-4" @submit.prevent="submit">
            <div class="space-y-1">
                <Label for="identitas">Email / User Code</Label>
                <Input id="identitas" v-model="form.identitas" type="text" class="w-full" placeholder="Enter your email or user code..." required autofocus autocomplete="username" />
                <p v-if="form.errors.identitas" class="text-sm text-destructive">{{ form.errors.identitas }}</p>
            </div>
            <div class="space-y-1">
                <Label for="password">Password</Label>
                <Input id="password" v-model="form.password" type="password" class="w-full" required autocomplete="current-password" />
                <p v-if="form.errors.password" class="text-sm text-destructive">{{ form.errors.password }}</p>
            </div>
            <Button type="submit" class="w-full" :disabled="form.processing">Sign In</Button>
        </form>
    </div>
</template>
