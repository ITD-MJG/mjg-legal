<script setup>
import { router } from '@inertiajs/vue3'
import { Button } from '@/Components/ui/button'

const props = defineProps({ row: { type: Object, required: true } })
const emit = defineEmits(['deleted'])

const confirmDelete = () => {
    if (!window.confirm('Delete this document?')) return
    router.delete(`/agreements/${props.row.uuid}`, { preserveScroll: true, onSuccess: () => emit('deleted') })
}
</script>

<template>
    <Button type="button" variant="destructive" size="sm" @click="confirmDelete">Delete</Button>
</template>
