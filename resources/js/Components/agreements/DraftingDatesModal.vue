<script setup>
import { reactive, watch } from 'vue'
import { router } from '@inertiajs/vue3'
import Modal from '../Modal.vue'

const props = defineProps({
    open: { type: Boolean, default: false },
    row: { type: Object, default: null },
})
const emit = defineEmits(['close'])
const draftFields = [
    'requested_date', 'review_sent_1', 'review_received_1', 'review_sent_2', 'review_received_2',
    'approval_print_date', 'approval_signed_mjg_date', 'approval_sent_date', 'archived_lac_date',
]
const draftForm = reactive({})
const draftNa = reactive({})

watch(() => props.open, (open) => {
    if (open && props.row) {
        draftFields.forEach((field) => {
            draftForm[field] = props.row[field] && props.row[field] !== 'N/A' ? props.row[field] : ''
            draftNa[field] = props.row[field] === 'N/A'
        })
    }
})

const save = () => {
    const payload = {}
    draftFields.forEach((field) => {
        if (draftNa[field]) payload[`${field}_na`] = '1'
        else payload[field] = draftForm[field] || ''
    })
    router.post(`/agreements/${props.row.id}/drafting-dates`, payload, { preserveScroll: true, onSuccess: () => emit('close') })
}
</script>

<template>
    <Modal :open="open" title="Update Drafting Dates" @close="$emit('close')">
        <form class="grid gap-3 md:grid-cols-2" @submit.prevent="save">
            <div v-for="field in draftFields" :key="field" class="space-y-1">
                <label class="label text-xs">{{ field.replaceAll('_', ' ') }}</label>
                <div class="flex items-center gap-2">
                    <input v-model="draftForm[field]" class="input w-full" placeholder="dd/mm/yyyy" :disabled="draftNa[field]" />
                    <label class="flex items-center gap-1 text-xs"><input v-model="draftNa[field]" type="checkbox" /> N/A</label>
                </div>
            </div>
            <div class="flex justify-end gap-2 md:col-span-2"><button type="button" class="btn" data-variant="outline" @click="$emit('close')">Cancel</button><button type="submit" class="btn">Save Drafting Dates</button></div>
        </form>
    </Modal>
</template>
