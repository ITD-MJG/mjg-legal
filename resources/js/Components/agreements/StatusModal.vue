<script setup>
import { reactive, watch } from 'vue'
import { router } from '@inertiajs/vue3'
import Modal from '../Modal.vue'

const props = defineProps({
    open: { type: Boolean, default: false },
    row: { type: Object, default: null },
    statusChoices: { type: Array, default: () => ['PENGAJUAN', 'BERJALAN', 'SELESAI'] },
})
const emit = defineEmits(['close'])
const form = reactive({ status_proses: 'BERJALAN', tanggal_selesai: '', catatan_status: '' })

watch(() => props.open, (open) => {
    if (open && props.row) {
        form.status_proses = props.row.status_proses || 'BERJALAN'
        form.tanggal_selesai = props.row.tanggal_selesai || ''
        form.catatan_status = ''
    }
})

const save = () => {
    router.post(`/agreements/${props.row.id}/status`, { ...form }, { preserveScroll: true, onSuccess: () => emit('close') })
}
</script>

<template>
    <Modal :open="open" title="Update Process Status" @close="$emit('close')">
        <form class="space-y-3" @submit.prevent="save">
            <div class="space-y-1">
                <label class="label">Status</label>
                <select v-model="form.status_proses" class="select w-full" required><option v-for="s in statusChoices" :key="s" :value="s">{{ s }}</option></select>
            </div>
            <div class="space-y-1"><label class="label">Tanggal Selesai</label><input v-model="form.tanggal_selesai" class="input w-full" placeholder="dd/mm/yyyy" /></div>
            <div class="space-y-1"><label class="label">Note</label><textarea v-model="form.catatan_status" class="textarea w-full" rows="2"></textarea></div>
            <div class="flex justify-end gap-2"><button type="button" class="btn" data-variant="outline" @click="$emit('close')">Cancel</button><button type="submit" class="btn">Update Status</button></div>
        </form>
    </Modal>
</template>
