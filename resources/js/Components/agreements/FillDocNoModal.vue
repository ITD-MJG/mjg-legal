<script setup>
import { reactive, watch } from 'vue'
import { router } from '@inertiajs/vue3'
import Modal from '../Modal.vue'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'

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
    router.post(`/agreements/${props.row.uuid}/document-number`, { ...form }, { preserveScroll: true, onSuccess: () => emit('close') })
}
</script>

<template>
    <Modal :open="open" title="Fill Document Number" @close="$emit('close')">
        <form class="space-y-3" @submit.prevent="save">
            <div class="space-y-1">
                <Label for="document_number">Document Number</Label>
                <Input id="document_number" v-model="form.document_number" class="w-full" required />
            </div>
            <div class="flex justify-end gap-2">
                <Button type="button" variant="outline" @click="$emit('close')">Cancel</Button>
                <Button type="submit">Save Document Number</Button>
            </div>
        </form>
    </Modal>
</template>
