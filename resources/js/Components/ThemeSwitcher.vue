<script setup>
import { Moon, Sun } from '@lucide/vue'
import { Button } from '@/Components/ui/button'

const toggleTheme = () => {
    const root = document.documentElement
    const dark = root.classList.toggle('dark')
    localStorage.setItem('themeMode', dark ? 'dark' : 'light')
}
</script>

<template>
    <Button
        type="button"
        variant="ghost"
        size="icon"
        aria-label="Toggle dark mode"
        title="Toggle dark mode"
        @click="toggleTheme"
    >
        <Sun class="size-4 dark:hidden" />
        <Moon class="hidden size-4 dark:block" />
    </Button>
</template>
