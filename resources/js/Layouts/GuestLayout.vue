<script setup>
import ThemeSwitcher from '../Components/ThemeSwitcher.vue'
import FlashMessage from '../Components/FlashMessage.vue'
</script>

<template>
    <div class="flex min-h-screen flex-col bg-muted/30">
        <header class="flex items-center justify-between px-6 py-4">
            <a href="/login" class="flex items-center gap-2 font-semibold text-foreground">
                <img src="/assets/img/logo_medquest.png" alt="Medquest" class="h-8 w-auto" />
                <span>Medquest Legal</span>
            </a>
            <ThemeSwitcher />
        </header>
        <main class="flex flex-1 flex-col items-center justify-center px-4 pb-12">
            <div class="w-full max-w-md space-y-4">
                <FlashMessage />
                <div class="card">
                    <div class="card-content">
                        <slot />
                    </div>
                </div>
            </div>
        </main>
    </div>
</template>
