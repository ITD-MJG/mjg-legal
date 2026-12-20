<script setup>
import { Head, useForm } from '@inertiajs/vue3'
import { Button } from '@/Components/ui/button'
import { Card, CardContent } from '@/Components/ui/card'
import {
    Field,
    FieldDescription,
    FieldError,
    FieldGroup,
    FieldLabel,
} from '@/Components/ui/field'
import { Input } from '@/Components/ui/input'

const form = useForm({ identitas: '', password: '' })
const submit = () => form.post('/login', { onFinish: () => form.reset('password') })
</script>

<template>
    <Head title="Sign In" />
    <div class="flex flex-col gap-6">
        <Card class="overflow-hidden p-0">
            <CardContent class="grid p-0 md:grid-cols-2">
                <form class="p-6 md:p-8" @submit.prevent="submit">
                    <FieldGroup>
                        <div class="flex flex-col items-center gap-2 text-center">
                            <h1 class="text-2xl font-bold">Legal Document System Monitoring</h1>
                            <p class="text-muted-foreground text-balance">Sign in to continue</p>
                        </div>
                        <Field>
                            <FieldLabel for="identitas">Email / User Code</FieldLabel>
                            <Input
                                id="identitas"
                                v-model="form.identitas"
                                type="text"
                                placeholder="Enter your email or user code..."
                                required
                                autofocus
                                autocomplete="username"
                            />
                            <FieldError v-if="form.errors.identitas">{{ form.errors.identitas }}</FieldError>
                        </Field>
                        <Field>
                            <FieldLabel for="password">Password</FieldLabel>
                            <Input
                                id="password"
                                v-model="form.password"
                                type="password"
                                required
                                autocomplete="current-password"
                            />
                            <FieldError v-if="form.errors.password">{{ form.errors.password }}</FieldError>
                        </Field>
                        <Field>
                            <Button type="submit" class="w-full" :disabled="form.processing">Sign In</Button>
                        </Field>
                    </FieldGroup>
                </form>
                <div class="relative hidden overflow-hidden bg-[#101098] md:block">
                    <div class="absolute inset-0 bg-[radial-gradient(circle_at_top_right,rgba(255,255,255,0.18),transparent_55%)]" />
                    <div class="relative flex h-full flex-col items-center justify-center gap-5 p-10 text-center text-white">
                        <img src="/assets/img/logo_medquest.png" alt="Medquest" class="w-52 rounded-md" />
                        <p class="text-sm font-medium text-white/80">Legal Document Monitoring System</p>
                    </div>
                </div>
            </CardContent>
        </Card>
        <FieldDescription class="px-6 text-center">Need access? Contact your Superadmin.</FieldDescription>
    </div>
</template>
