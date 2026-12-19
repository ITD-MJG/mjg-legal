<script setup>
import { reactive, watch } from 'vue'
import { router } from '@inertiajs/vue3'
import Modal from '../Modal.vue'

const props = defineProps({
    open: { type: Boolean, default: false },
    row: { type: Object, default: null },
})
const emit = defineEmits(['close'])
const form = reactive({ catatan_baru: '', tanggal_input: '', new_expiry_date: '' })

watch(() => props.open, (open) => {
    if (open) {
        form.catatan_baru = ''
        form.tanggal_input = ''
        form.new_expiry_date = ''
    }
})

const save = () => {
    router.post(`/agreements/${props.row.id}/notes`, { ...form }, { preserveScroll: true, onSuccess: () => emit('close') })
}
</script>

<template>
    <Modal :open="open" title="Add Note" @close="$emit('close')">
        <form class="space-y-3" @submit.prevent="save">
            <div class="space-y-1"><label class="label">Note</label><textarea v-model="form.catatan_baru" class="textarea w-full" rows="3" required></textarea></div>
            <div class="grid gap-3 md:grid-cols-2">
                <div class="space-y-1"><label class="label">Note Date</label><input v-model="form.tanggal_input" class="input w-full" placeholder="dd/mm/yyyy" /></div>
                <div class="space-y-1"><label class="label">New Expiry Date (optional)</label><input v-model="form.new_expiry_date" class="input w-full" placeholder="dd/mm/yyyy" /></div>
            </div>
            <div class="flex justify-end gap-2"><button type="button" class="btn" data-variant="outline" @click="$emit('close')">Cancel</button><button type="submit" class="btn">Save Note</button></div>
        </form>
    </Modal>
</template>
