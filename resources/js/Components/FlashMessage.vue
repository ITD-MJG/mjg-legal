<script setup>
import { computed } from 'vue'
import { usePage } from '@inertiajs/vue3'

const page = usePage()
const flash = computed(() => page.props.flash)
const message = computed(() => flash.value?.message || '')
const type = computed(() => {
    const t = flash.value?.type || 'info'
    return ['success', 'error', 'warning', 'info'].includes(t) ? t : 'info'
})
</script>

<template>
    <div v-if="message" class="alert" :data-variant="type === 'error' ? 'destructive' : type" role="alert">
        <div v-html="message" />
    </div>
</template>
