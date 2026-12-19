<script setup>
defineProps({
    accept: { type: String, default: '.pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx' },
})
defineEmits(['selected'])
</script>

<template>
    <input type="file" class="input w-full" :accept="accept" @change="$emit('selected', $event.target.files?.[0] || null)" />
</template>
