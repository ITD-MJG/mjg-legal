<script setup>
defineProps({
    open: { type: Boolean, default: false },
    title: { type: String, default: '' },
})
const emit = defineEmits(['close'])
</script>

<template>
    <div v-if="open" class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-black/50 p-4 pt-12" @click.self="emit('close')">
        <div class="card w-full max-w-2xl" role="dialog" aria-modal="true">
            <div class="card-header flex items-center justify-between gap-4">
                <h2 class="card-title">{{ title }}</h2>
                <button type="button" class="btn" data-variant="ghost" data-size="icon-sm" aria-label="Close" @click="emit('close')">✕</button>
            </div>
            <div class="card-content">
                <slot />
            </div>
        </div>
    </div>
</template>
