<script setup>
import { Head, useForm } from '@inertiajs/vue3'
import FlashMessage from '@/Components/FlashMessage.vue'
import ThemeSwitcher from '@/Components/ThemeSwitcher.vue'
import { Button } from '@/Components/ui/button'
import {
    Field,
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
    <div class="grid min-h-svh w-full lg:grid-cols-2">
        <section class="relative flex min-h-[300px] overflow-hidden bg-[#101098] px-6 py-10 text-white sm:px-10 lg:min-h-svh lg:px-16">
            <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_top_right,rgba(255,255,255,0.2),transparent_55%)]" />
            <div class="pointer-events-none absolute -bottom-24 -left-24 size-80 rounded-full bg-white/10 blur-3xl" />
            <div class="relative flex w-full flex-col items-center justify-center text-center">
                <img src="/assets/img/logo_medquest.png" alt="Medquest" class="w-48 rounded-xl shadow-lg sm:w-56 lg:w-72" />
                <h1 class="mt-8 text-3xl font-bold tracking-tight sm:text-4xl lg:text-5xl">Medquest Legal</h1>
                <p class="mt-3 max-w-md text-sm text-white/80 sm:text-base lg:text-lg">Legal Document System Monitoring</p>
            </div>
        </section>

        <section class="relative flex min-h-[520px] items-center justify-center px-5 py-12 sm:px-10 lg:min-h-svh lg:px-16">
            <div class="absolute top-4 right-4 sm:top-6 sm:right-6">
                <ThemeSwitcher />
            </div>
            <div class="w-full max-w-lg space-y-6">
                <FlashMessage />
                <div class="space-y-2">
                    <h2 class="text-3xl font-bold tracking-tight sm:text-4xl">Sign In</h2>
                    <p class="text-base text-muted-foreground">Enter your credentials to access the monitoring dashboard.</p>
                </div>
                <form @submit.prevent="submit">
                    <FieldGroup class="gap-6">
                        <Field class="gap-2.5">
                            <FieldLabel for="identitas" class="text-base">Email / User Code</FieldLabel>
                            <Input
                                id="identitas"
                                v-model="form.identitas"
                                type="text"
                                class="h-12 px-4 text-base md:text-base"
                                placeholder="Enter your email or user code..."
                                required
                                autofocus
                                autocomplete="username"
                            />
                            <FieldError v-if="form.errors.identitas">{{ form.errors.identitas }}</FieldError>
                        </Field>
                        <Field class="gap-2.5">
                            <FieldLabel for="password" class="text-base">Password</FieldLabel>
                            <Input
                                id="password"
                                v-model="form.password"
                                type="password"
                                class="h-12 px-4 text-base md:text-base"
                                required
                                autocomplete="current-password"
                            />
                            <FieldError v-if="form.errors.password">{{ form.errors.password }}</FieldError>
                        </Field>
                        <Field>
                            <Button type="submit" class="h-12 w-full text-base" :disabled="form.processing">Sign In</Button>
                        </Field>
                    </FieldGroup>
                </form>
                <p class="text-center text-sm text-muted-foreground">Need access? Contact your Superadmin.</p>
            </div>
        </section>
    </div>
</template>
