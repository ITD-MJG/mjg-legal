<script setup>
const toggleTheme = () => {
    if (window.basecoat?.theme?.toggle) {
        window.basecoat.theme.toggle()
        return
    }
    const root = document.documentElement
    const dark = root.classList.toggle('dark')
    localStorage.setItem('themeMode', dark ? 'dark' : 'light')
}
</script>

<template>
    <button type="button" class="btn" data-variant="ghost" data-size="icon" data-tooltip="Toggle dark mode" data-side="bottom" data-align="end" aria-label="Toggle dark mode" @click="toggleTheme">
        <svg class="size-4 dark:hidden" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4" /><path d="M12 2v2" /><path d="M12 20v2" /><path d="m4.93 4.93 1.41 1.41" /><path d="m17.66 17.66 1.41 1.41" /><path d="M2 12h2" /><path d="M20 12h2" /><path d="m6.34 17.66-1.41 1.41" /><path d="m19.07 4.93-1.41 1.41" /></svg>
        <svg class="hidden size-4 dark:block" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z" /></svg>
        <span class="sr-only">Toggle theme</span>
    </button>
</template>
