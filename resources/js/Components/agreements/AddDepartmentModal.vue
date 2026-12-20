<script setup>
import { reactive, watch } from 'vue'
import { router } from '@inertiajs/vue3'
import Modal from '../Modal.vue'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'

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
            <div class="space-y-1">
                <Label for="kode_dept">Department Code</Label>
                <Input id="kode_dept" v-model="form.kode_dept" class="w-full" required />
            </div>
            <div class="space-y-1">
                <Label for="nama_dept">Department Name</Label>
                <Input id="nama_dept" v-model="form.nama_dept" class="w-full" required />
            </div>
            <div class="flex justify-end gap-2">
                <Button type="button" variant="outline" @click="$emit('close')">Cancel</Button>
                <Button type="submit">Save Department</Button>
            </div>
        </form>
    </Modal>
</template>
