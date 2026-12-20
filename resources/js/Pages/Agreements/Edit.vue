<script setup>
import { Head } from '@inertiajs/vue3'
import AgreementForm from '../../Components/AgreementForm.vue'

const props = defineProps({
    id: { type: Number, required: true },
    uuid: { type: String, default: '' },
    agr: { type: Object, default: () => ({}) },
    docType: { type: String, default: '' },
    typeMeta: { type: Object, default: () => ({}) },
    departments: { type: Array, default: () => [] },
    isExpNa: { type: Boolean, default: false },
    draftingParents: { type: Array, default: () => [] },
    suggestedChildDocNo: { type: String, default: '' },
    allowedDocTypes: { type: Array, default: () => [] },
    companyOptions: { type: Array, default: () => [] },
})
</script>

<template>
    <Head title="Edit Document" />
    <div class="space-y-4">
        <div>
            <h1 class="text-2xl font-semibold">Edit Document</h1>
            <p class="text-sm text-muted-foreground">Update document information and validity.</p>
        </div>
        <AgreementForm
            mode="edit"
            method="patch"
            :action="`/agreements/${props.uuid}`"
            :agr="agr"
            :doc-type="docType"
            :is-exp-na="isExpNa"
            :departments="departments"
            :drafting-parents="draftingParents"
            :suggested-child-doc-no="suggestedChildDocNo"
            :allowed-doc-types="allowedDocTypes"
            :company-options="companyOptions"
        />
    </div>
</template>
