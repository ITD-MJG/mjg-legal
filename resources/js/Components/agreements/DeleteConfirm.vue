<script setup>
import { router } from '@inertiajs/vue3'

const props = defineProps({ row: { type: Object, required: true } })
const emit = defineEmits(['deleted'])

const confirmDelete = () => {
    if (!window.confirm('Delete this document?')) return
    router.delete(`/agreements/${props.row.id}`, { preserveScroll: true, onSuccess: () => emit('deleted') })
}
</script>

<template>
    <button type="button" class="btn" data-variant="destructive" data-size="sm" @click="confirmDelete">Delete</button>
</template>
