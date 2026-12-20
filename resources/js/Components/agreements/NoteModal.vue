<script setup>
import { reactive, watch } from 'vue'
import { router } from '@inertiajs/vue3'
import Modal from '../Modal.vue'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import { Textarea } from '@/Components/ui/textarea'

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
    router.post(`/agreements/${props.row.uuid}/notes`, { ...form }, { preserveScroll: true, onSuccess: () => emit('close') })
}
</script>

<template>
    <Modal :open="open" title="Add Note" @close="$emit('close')">
        <form class="space-y-3" @submit.prevent="save">
            <div class="space-y-1">
                <Label for="catatan_baru">Note</Label>
                <Textarea id="catatan_baru" v-model="form.catatan_baru" class="w-full" rows="3" required />
            </div>
            <div class="grid gap-3 md:grid-cols-2">
                <div class="space-y-1">
                    <Label for="tanggal_input">Note Date</Label>
                    <Input id="tanggal_input" v-model="form.tanggal_input" class="w-full" placeholder="dd/mm/yyyy" />
                </div>
                <div class="space-y-1">
                    <Label for="new_expiry_date">New Expiry Date (optional)</Label>
                    <Input id="new_expiry_date" v-model="form.new_expiry_date" class="w-full" placeholder="dd/mm/yyyy" />
                </div>
            </div>
            <div class="flex justify-end gap-2">
                <Button type="button" variant="outline" @click="$emit('close')">Cancel</Button>
                <Button type="submit">Save Note</Button>
            </div>
        </form>
    </Modal>
</template>
