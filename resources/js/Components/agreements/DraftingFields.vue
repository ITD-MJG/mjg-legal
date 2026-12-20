<script setup>
import { CardContent } from '@/Components/ui/card'

defineProps({
    agr: { type: Object, default: () => ({}) },
    fields: { type: Array, default: () => [] },
})
</script>

<template>
    <CardContent class="grid gap-3 md:grid-cols-2">
        <div class="md:col-span-2"><div class="text-xs text-muted-foreground">Form of Agreement</div><div class="font-medium">{{ agr.form_of_agreement || '-' }}</div></div>
        <div v-for="field in fields" :key="field">
            <div class="text-xs text-muted-foreground">{{ field.replaceAll('_', ' ') }}</div>
            <div class="whitespace-pre-wrap font-medium">{{ agr[field] || '-' }}</div>
        </div>
    </CardContent>
</template>
