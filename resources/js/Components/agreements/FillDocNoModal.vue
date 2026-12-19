<script setup>
import { reactive, watch } from 'vue'
import { router } from '@inertiajs/vue3'
import Modal from '../Modal.vue'

const props = defineProps({
    open: { type: Boolean, default: false },
    row: { type: Object, default: null },
})
const emit = defineEmits(['close'])
const form = reactive({ document_number: '' })

watch(() => props.open, (open) => {
    if (open && props.row) {
        form.document_number = props.row.document_number || props.row.suggested_child_doc_no || ''
    }
})

const save = () => {
    router.post(`/agreements/${props.row.id}/document-number`, { ...form }, { preserveScroll: true, onSuccess: () => emit('close') })
}
</script>

<template>
    <Modal :open="open" title="Fill Document Number" @close="$emit('close')">
        <form class="space-y-3" @submit.prevent="save">
            <div class="space-y-1"><label class="label">Document Number</label><input v-model="form.document_number" class="input w-full" required /></div>
            <div class="flex justify-end gap-2"><button type="button" class="btn" data-variant="outline" @click="$emit('close')">Cancel</button><button type="submit" class="btn">Save Document Number</button></div>
        </form>
    </Modal>
</template>
