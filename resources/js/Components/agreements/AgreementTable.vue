<script setup>
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import DeleteConfirm from './DeleteConfirm.vue'
import { Badge } from '@/Components/ui/badge'
import { Button } from '@/Components/ui/button'
import { Card } from '@/Components/ui/card'
import { Checkbox } from '@/Components/ui/checkbox'
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/Components/ui/table'
import SortableTableHead from '@/Components/SortableTableHead.vue'

const props = defineProps({
    agreements: { type: Array, default: () => [] },
    selectedIds: { type: Array, default: () => [] },
    canManageDepartments: { type: Boolean, default: false },
    canFillDocumentNumber: { type: Boolean, default: false },
    sort: { type: String, default: 'default' },
    dir: { type: String, default: 'asc' },
})
const emit = defineEmits(['update:selectedIds', 'open-status', 'open-note', 'open-draft', 'open-docno', 'deleted', 'sort'])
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
    <Card class="gap-0 overflow-visible py-0">
        <slot name="toolbar" />
        <div class="overflow-x-auto rounded-b-xl px-0">
            <Table class="w-full min-w-[980px] text-sm">
                <TableHeader class="bg-muted/40 text-xs text-muted-foreground">
                    <TableRow class="border-b text-left hover:bg-transparent">
                        <TableHead class="w-10 p-3 font-medium">
                            <Checkbox v-model="allSelected" aria-label="Select all" />
                        </TableHead>
                        <SortableTableHead label="Document No" column="document_number" :sort="sort" :dir="dir" class="w-[170px] p-3 font-medium" @sort="$emit('sort', $event)" />
                        <SortableTableHead label="Detail" column="detail" :sort="sort" :dir="dir" class="p-3 font-medium" @sort="$emit('sort', $event)" />
                        <SortableTableHead label="Department" column="department" :sort="sort" :dir="dir" class="w-[76px] p-3 font-medium" @sort="$emit('sort', $event)" />
                        <SortableTableHead label="Status" column="status" :sort="sort" :dir="dir" class="w-[104px] p-3 font-medium" @sort="$emit('sort', $event)" />
                        <SortableTableHead label="Effective" column="effective" :sort="sort" :dir="dir" class="w-[112px] p-3 font-medium" @sort="$emit('sort', $event)" />
                        <SortableTableHead label="Expiry" column="expiry" :sort="sort" :dir="dir" class="w-[150px] p-3 font-medium" @sort="$emit('sort', $event)" />
                        <TableHead class="w-[188px] p-3 font-medium">Actions</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow
                        v-for="row in agreements"
                        :key="row.id"
                        class="border-b align-top transition-colors last:border-0 hover:bg-muted/30"
                        :class="row.row_class"
                    >
                        <TableCell class="p-3 align-top">
                            <Checkbox
                                :model-value="selectedIds.includes(row.id)"
                                :aria-label="`Select ${row.id}`"
                                @update:model-value="(checked) => toggle(row.id, !!checked)"
                            />
                        </TableCell>
                        <TableCell class="whitespace-normal p-3 align-top">
                            <Link :href="`/detail/${row.uuid}`" class="font-medium break-words underline-offset-2 hover:underline">{{ row.document_number || '(No Document Number)' }}</Link>
                            <div v-if="row.parent_doc" class="text-xs text-muted-foreground">Parent: {{ row.parent_doc.document_number }}</div>
                            <Badge v-if="row.is_canceled" variant="destructive" class="mt-1">Canceled</Badge>
                        </TableCell>
                        <TableCell class="whitespace-normal p-3 align-top">
                            <div class="font-medium">{{ row.customer || row.document_title }}</div>
                            <div class="text-xs text-muted-foreground">{{ row.document_title }}</div>
                            <div v-if="row.product_description" class="text-xs text-muted-foreground">Product: {{ row.product_description }}</div>
                            <div v-if="row.issued_by || row.principal_name" class="text-xs text-muted-foreground">Issued By: {{ row.issued_by }} · Principal: {{ row.principal_name }}</div>
                        </TableCell>
                        <TableCell class="whitespace-nowrap p-3 align-top">{{ row.department }}</TableCell>
                        <TableCell class="whitespace-nowrap p-3 align-top">
                            <Badge variant="outline" :class="row.status_badge_class">{{ row.status_label }}</Badge>
                        </TableCell>
                        <TableCell class="whitespace-nowrap p-3 align-top">{{ row.effective_formatted }}</TableCell>
                        <TableCell class="whitespace-nowrap p-3 align-top">
                            <div>{{ row.expiry_formatted }}</div>
                            <div class="text-xs" :class="expiryLabelClass(row.expiry_info?.status)">{{ row.expiry_info?.label }}</div>
                        </TableCell>
                        <TableCell class="whitespace-normal p-3 align-top">
                            <div class="flex flex-wrap gap-1">
                                <Button as-child variant="outline" size="sm">
                                    <Link :href="`/edit/${row.uuid}`">Edit</Link>
                                </Button>
                                <Button type="button" variant="outline" size="sm" @click="$emit('open-status', row)">Status</Button>
                                <Button type="button" variant="outline" size="sm" @click="$emit('open-note', row)">Note</Button>
                                <Button v-if="row.doc_type === 'DRAFTING_REVIEW'" type="button" variant="outline" size="sm" @click="$emit('open-draft', row)">Draft Dates</Button>
                                <Button v-if="canFillDocumentNumber" type="button" variant="outline" size="sm" @click="$emit('open-docno', row)">Fill Doc No</Button>
                                <DeleteConfirm :row="row" @deleted="$emit('deleted')" />
                            </div>
                        </TableCell>
                    </TableRow>
                    <TableRow v-if="!agreements.length">
                        <TableCell colspan="8" class="whitespace-normal p-8 text-center text-muted-foreground">No documents found.</TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </div>
    </Card>
</template>
