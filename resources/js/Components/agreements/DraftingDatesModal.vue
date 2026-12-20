<script setup>
import { reactive, watch } from 'vue'
import { router } from '@inertiajs/vue3'
import Modal from '../Modal.vue'
import { Button } from '@/Components/ui/button'
import { Checkbox } from '@/Components/ui/checkbox'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'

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
    router.post(`/agreements/${props.row.uuid}/drafting-dates`, payload, { preserveScroll: true, onSuccess: () => emit('close') })
}
</script>

<template>
    <Modal :open="open" title="Update Drafting Dates" @close="$emit('close')">
        <form class="grid gap-3 md:grid-cols-2" @submit.prevent="save">
            <div v-for="field in draftFields" :key="field" class="space-y-1">
                <Label :for="field" class="text-xs">{{ field.replaceAll('_', ' ') }}</Label>
                <div class="flex items-center gap-2">
                    <Input :id="field" v-model="draftForm[field]" class="w-full" placeholder="dd/mm/yyyy" :disabled="draftNa[field]" />
                    <div class="flex items-center gap-1 text-xs">
                        <Checkbox :id="`${field}_na`" v-model="draftNa[field]" />
                        <Label :for="`${field}_na`" class="text-xs font-normal">N/A</Label>
                    </div>
                </div>
            </div>
            <div class="flex justify-end gap-2 md:col-span-2">
                <Button type="button" variant="outline" @click="$emit('close')">Cancel</Button>
                <Button type="submit">Save Drafting Dates</Button>
            </div>
        </form>
    </Modal>
</template>
