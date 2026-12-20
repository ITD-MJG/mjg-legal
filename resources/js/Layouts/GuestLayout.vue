<script setup>
import { computed } from 'vue'
import { usePage } from '@inertiajs/vue3'
import ThemeSwitcher from '@/Components/ThemeSwitcher.vue'
import FlashMessage from '@/Components/FlashMessage.vue'

const page = usePage()
const isLogin = computed(() => page.component === 'Auth/Login')
</script>

<template>
    <div v-if="isLogin" class="min-h-svh bg-background">
        <slot />
    </div>
    <div v-else class="flex min-h-svh flex-col bg-muted/30">
        <header class="flex items-center justify-between px-6 py-4">
            <a href="/login" class="flex items-center gap-2 font-semibold text-foreground">
                <img src="/assets/img/logo_medquest.png" alt="Medquest" class="h-8 w-auto" />
                <span>Medquest Legal</span>
            </a>
            <ThemeSwitcher />
        </header>
        <main class="flex flex-1 flex-col items-center justify-center px-4 pb-12 md:px-10">
            <div class="w-full max-w-4xl space-y-4">
                <FlashMessage />
                <slot />
            </div>
        </main>
    </div>
</template>
