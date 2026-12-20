<script setup>
import { Input } from '@/Components/ui/input'

defineProps({
    accept: { type: String, default: '.pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx' },
})
defineEmits(['selected'])
</script>

<template>
    <Input type="file" class="w-full" :accept="accept" @change="$emit('selected', $event.target.files?.[0] || null)" />
</template>
