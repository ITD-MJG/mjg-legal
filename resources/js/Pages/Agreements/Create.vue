<script setup>
import { Head } from '@inertiajs/vue3'
import AgreementForm from '../../Components/AgreementForm.vue'

defineProps({
    departments: { type: Array, default: () => [] },
    nextNums: { type: Object, default: () => ({}) },
    selectedDocType: { type: String, default: '' },
    preselectedDept: { type: String, default: '' },
    draftingParents: { type: Array, default: () => [] },
    allowedDocTypes: { type: Array, default: () => [] },
    companyOptions: { type: Array, default: () => [] },
})
</script>

<template>
    <Head title="Add New Document" />
    <div class="space-y-4">
        <div>
            <h1 class="text-2xl font-semibold">Add New Document</h1>
            <p class="text-sm text-muted-foreground">Create a new legal document record.</p>
        </div>
        <AgreementForm
            mode="create"
            action="/agreements"
            :departments="departments"
            :next-nums="nextNums"
            :selected-doc-type="selectedDocType"
            :preselected-dept="preselectedDept"
            :drafting-parents="draftingParents"
            :allowed-doc-types="allowedDocTypes"
            :company-options="companyOptions"
        />
    </div>
</template>
