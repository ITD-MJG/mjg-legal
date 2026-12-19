<script setup>
import { reactive, watch } from 'vue'
import { router } from '@inertiajs/vue3'
import Modal from '../Modal.vue'

const props = defineProps({ open: { type: Boolean, default: false } })
const emit = defineEmits(['close'])
const form = reactive({ kode_dept: '', nama_dept: '' })

watch(() => props.open, (open) => {
    if (open) {
        form.kode_dept = ''
        form.nama_dept = ''
    }
})

const save = () => {
    router.post('/departments', { ...form }, { preserveScroll: true, onSuccess: () => emit('close') })
}
</script>

<template>
    <Modal :open="open" title="Add Department" @close="$emit('close')">
        <form class="space-y-3" @submit.prevent="save">
            <div class="space-y-1"><label class="label">Department Code</label><input v-model="form.kode_dept" class="input w-full" required /></div>
            <div class="space-y-1"><label class="label">Department Name</label><input v-model="form.nama_dept" class="input w-full" required /></div>
            <div class="flex justify-end gap-2"><button type="button" class="btn" data-variant="outline" @click="$emit('close')">Cancel</button><button type="submit" class="btn">Save Department</button></div>
        </form>
    </Modal>
</template>
