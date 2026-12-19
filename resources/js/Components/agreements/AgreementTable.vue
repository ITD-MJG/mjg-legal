<script setup>
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import DeleteConfirm from './DeleteConfirm.vue'

const props = defineProps({
    agreements: { type: Array, default: () => [] },
    selectedIds: { type: Array, default: () => [] },
    canManageDepartments: { type: Boolean, default: false },
    canFillDocumentNumber: { type: Boolean, default: false },
})
const emit = defineEmits(['update:selectedIds', 'open-status', 'open-note', 'open-draft', 'open-docno', 'deleted'])
const allSelected = computed({
    get: () => props.agreements.length > 0 && props.selectedIds.length === props.agreements.length,
    set: (checked) => emit('update:selectedIds', checked ? props.agreements.map((r) => r.id) : []),
})
const toggle = (id, checked) => {
    const next = checked ? [...props.selectedIds, id] : props.selectedIds.filter((v) => v !== id)
    emit('update:selectedIds', next)
}
const expiryLabelClass = (status) => {
    if (status === 'expired') return 'font-medium text-destructive'
    if (status === 'warning') return 'font-medium text-amber-700 dark:text-amber-400'
    return 'text-muted-foreground'
}
</script>

<template>
    <div class="card gap-0 overflow-visible py-0">
        <slot name="toolbar" />
        <div class="overflow-x-auto rounded-b-xl px-0">
            <table class="table w-full min-w-[980px] text-sm">
                <thead class="bg-muted/40 text-xs text-muted-foreground">
                    <tr class="border-b text-left">
                        <th class="w-10 p-3 font-medium">
                            <input v-model="allSelected" type="checkbox" class="input" aria-label="Select all" />
                        </th>
                        <th class="w-[170px] p-3 font-medium">Document No</th>
                        <th class="p-3 font-medium">Detail</th>
                        <th class="w-[76px] p-3 font-medium">Department</th>
                        <th class="w-[104px] p-3 font-medium">Status</th>
                        <th class="w-[112px] p-3 font-medium">Effective</th>
                        <th class="w-[150px] p-3 font-medium">Expiry</th>
                        <th class="w-[188px] p-3 font-medium">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="row in agreements"
                        :key="row.id"
                        class="border-b align-top transition-colors last:border-0 hover:bg-muted/30"
                        :class="row.row_class"
                    >
                        <td class="p-3 align-top">
                            <input :checked="selectedIds.includes(row.id)" type="checkbox" class="input" :aria-label="`Select ${row.id}`" @change="toggle(row.id, $event.target.checked)" />
                        </td>
                        <td class="whitespace-normal p-3 align-top">
                            <Link :href="`/detail/${row.id}`" class="font-medium break-words underline-offset-2 hover:underline">{{ row.document_number || '(No Document Number)' }}</Link>
                            <div v-if="row.parent_doc" class="text-xs text-muted-foreground">Parent: {{ row.parent_doc.document_number }}</div>
                            <div v-if="row.is_canceled" class="badge mt-1" data-variant="destructive">Canceled</div>
                        </td>
                        <td class="whitespace-normal p-3 align-top">
                            <div class="font-medium">{{ row.customer || row.document_title }}</div>
                            <div class="text-xs text-muted-foreground">{{ row.document_title }}</div>
                            <div v-if="row.product_description" class="text-xs text-muted-foreground">Product: {{ row.product_description }}</div>
                            <div v-if="row.issued_by || row.principal_name" class="text-xs text-muted-foreground">Issued By: {{ row.issued_by }} · Principal: {{ row.principal_name }}</div>
                        </td>
                        <td class="whitespace-nowrap p-3 align-top">{{ row.department }}</td>
                        <td class="whitespace-nowrap p-3 align-top">
                            <span class="badge border" :class="row.status_badge_class">{{ row.status_label }}</span>
                        </td>
                        <td class="whitespace-nowrap p-3 align-top">{{ row.effective_formatted }}</td>
                        <td class="whitespace-nowrap p-3 align-top">
                            <div>{{ row.expiry_formatted }}</div>
                            <div class="text-xs" :class="expiryLabelClass(row.expiry_info?.status)">{{ row.expiry_info?.label }}</div>
                        </td>
                        <td class="whitespace-normal p-3 align-top">
                            <div class="flex flex-wrap gap-1">
                                <Link :href="`/edit/${row.id}`" class="btn" data-variant="outline" data-size="sm">Edit</Link>
                                <button type="button" class="btn" data-variant="outline" data-size="sm" @click="$emit('open-status', row)">Status</button>
                                <button type="button" class="btn" data-variant="outline" data-size="sm" @click="$emit('open-note', row)">Note</button>
                                <button v-if="row.doc_type === 'DRAFTING_REVIEW'" type="button" class="btn" data-variant="outline" data-size="sm" @click="$emit('open-draft', row)">Draft Dates</button>
                                <button v-if="canFillDocumentNumber" type="button" class="btn" data-variant="outline" data-size="sm" @click="$emit('open-docno', row)">Fill Doc No</button>
                                <DeleteConfirm :row="row" @deleted="$emit('deleted')" />
                            </div>
                        </td>
                    </tr>
                    <tr v-if="!agreements.length">
                        <td colspan="8" class="whitespace-normal p-8 text-center text-muted-foreground">No documents found.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
