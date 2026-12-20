<script setup>
import { reactive, watch } from 'vue'
import { router } from '@inertiajs/vue3'
import Modal from '../Modal.vue'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import { NativeSelect, NativeSelectOption } from '@/Components/ui/native-select'
import { Textarea } from '@/Components/ui/textarea'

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
    router.post(`/agreements/${props.row.uuid}/status`, { ...form }, { preserveScroll: true, onSuccess: () => emit('close') })
}
</script>

<template>
    <Modal :open="open" title="Update Process Status" @close="$emit('close')">
        <form class="space-y-3" @submit.prevent="save">
            <div class="space-y-1">
                <Label for="status_proses">Status</Label>
                <NativeSelect id="status_proses" v-model="form.status_proses" class="w-full" required>
                    <NativeSelectOption v-for="s in statusChoices" :key="s" :value="s">{{ s }}</NativeSelectOption>
                </NativeSelect>
            </div>
            <div class="space-y-1">
                <Label for="tanggal_selesai">Tanggal Selesai</Label>
                <Input id="tanggal_selesai" v-model="form.tanggal_selesai" class="w-full" placeholder="dd/mm/yyyy" />
            </div>
            <div class="space-y-1">
                <Label for="catatan_status">Note</Label>
                <Textarea id="catatan_status" v-model="form.catatan_status" class="w-full" rows="2" />
            </div>
            <div class="flex justify-end gap-2">
                <Button type="button" variant="outline" @click="$emit('close')">Cancel</Button>
                <Button type="submit">Update Status</Button>
            </div>
        </form>
    </Modal>
</template>
