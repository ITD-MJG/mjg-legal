<script setup>
import { computed } from 'vue'
import { usePage } from '@inertiajs/vue3'
import { Alert, AlertDescription } from '@/Components/ui/alert'

const page = usePage()
const flash = computed(() => page.props.flash)
const message = computed(() => flash.value?.message || '')
const type = computed(() => {
    const t = flash.value?.type || 'info'
    return ['success', 'error', 'warning', 'info'].includes(t) ? t : 'info'
})
const toneClass = computed(
    () =>
        ({
            success:
                'border-emerald-500/30 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300',
            warning:
                'border-amber-500/30 bg-amber-500/10 text-amber-700 dark:text-amber-300',
            info: 'border-sky-500/30 bg-sky-500/10 text-sky-700 dark:text-sky-300',
        })[type.value],
)
</script>

<template>
    <Alert
        v-if="message"
        :variant="type === 'error' ? 'destructive' : 'default'"
        :class="toneClass"
        role="alert"
    >
        <AlertDescription>
            <div v-html="message" />
        </AlertDescription>
    </Alert>
</template>
