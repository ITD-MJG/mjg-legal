<script setup>
import { computed, ref } from 'vue'
import { Button } from '@/Components/ui/button'
import { Checkbox } from '@/Components/ui/checkbox'
import { DropdownMenu, DropdownMenuContent, DropdownMenuTrigger } from '@/Components/ui/dropdown-menu'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import { NativeSelect, NativeSelectOption } from '@/Components/ui/native-select'

const props = defineProps({
    f: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
    departments: { type: Array, default: () => [] },
})
const emit = defineEmits(['apply', 'reset'])

const open = ref(false)
const activeFilterCount = computed(() => {
    let count = 0
    if (props.f.dept && props.f.dept !== 'ALL') count++
    if (props.f.doc_type && props.f.doc_type !== 'ALL') count++
    if (props.f.status && props.f.status !== 'ALL') count++
    if (props.f.company && props.f.company !== 'ALL') count++
    if (props.f.date_field && props.f.date_field !== 'expiry_date') count++
    if (props.f.date_from || props.f.date_to) count++
    if (props.f.pending_docno) count++
    if (props.f.sort && props.f.sort !== 'default') count++
    return count
})

const apply = () => {
    open.value = false
    emit('apply')
}
const reset = () => {
    open.value = false
    emit('reset')
}
</script>

<template>
    <DropdownMenu v-model:open="open" :modal="false">
        <DropdownMenuTrigger as-child>
            <Button
                id="filter-trigger"
                type="button"
                variant="outline"
                :aria-label="activeFilterCount ? `Filter (${activeFilterCount} active)` : 'Filter'"
            >
                <svg class="size-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3" /></svg>
                <span>Filter</span>
                <span v-if="activeFilterCount" class="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-muted px-1.5 text-xs font-medium tabular-nums">{{ activeFilterCount }}</span>
            </Button>
        </DropdownMenuTrigger>

        <DropdownMenuContent align="end" class="w-[min(40rem,calc(100vw-3.5rem))] overflow-hidden p-0 shadow-lg">
            <form id="filter-popover" class="flex flex-col" @submit.prevent="apply">
                <div class="border-b px-4 py-3">
                    <h2 class="text-sm font-semibold">Filters</h2>
                    <p class="text-xs text-muted-foreground">Narrow the dashboard by department, status, or date range.</p>
                </div>

                <div class="max-h-[min(65vh,32rem)] space-y-4 overflow-y-auto p-4">
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="space-y-1">
                            <Label for="filter-dept" class="text-xs">Filter Department:</Label>
                            <NativeSelect id="filter-dept" v-model="f.dept" class="w-full">
                                <NativeSelectOption value="ALL">All Departments</NativeSelectOption>
                                <NativeSelectOption v-for="d in departments" :key="d.kode_dept" :value="d.kode_dept">{{ d.kode_dept }}</NativeSelectOption>
                            </NativeSelect>
                        </div>
                        <div class="space-y-1">
                            <Label for="filter-doc-type" class="text-xs">Document Type</Label>
                            <NativeSelect id="filter-doc-type" v-model="f.doc_type" class="w-full">
                                <NativeSelectOption value="ALL">All Types</NativeSelectOption>
                                <NativeSelectOption value="COOPERATION">Cooperation Agreement</NativeSelectOption>
                                <NativeSelectOption value="COMPANY">Original Company Doc</NativeSelectOption>
                                <NativeSelectOption value="PRINCIPAL">Principal Document</NativeSelectOption>
                                <NativeSelectOption value="DRAFTING_REVIEW">Drafting / Review Log</NativeSelectOption>
                            </NativeSelect>
                        </div>
                        <div class="space-y-1">
                            <Label for="filter-status" class="text-xs">Status</Label>
                            <NativeSelect id="filter-status" v-model="f.status" class="w-full">
                                <NativeSelectOption value="ALL">All Status</NativeSelectOption>
                                <NativeSelectOption value="EXPIRED">Expired</NativeSelectOption>
                                <NativeSelectOption value="H90_60">H-90 to H-60</NativeSelectOption>
                                <NativeSelectOption value="H30_14">H-30 to H-14</NativeSelectOption>
                                <NativeSelectOption value="H7_3">H-7 to H-3</NativeSelectOption>
                                <NativeSelectOption value="DEADLINE_ALL">Deadline (H-90 to H-0)</NativeSelectOption>
                                <NativeSelectOption value="ACTIVE">Active / No Expiry</NativeSelectOption>
                            </NativeSelect>
                        </div>
                        <div class="space-y-1">
                            <Label for="filter-company" class="text-xs">Company</Label>
                            <NativeSelect id="filter-company" v-model="f.company" class="w-full">
                                <NativeSelectOption value="ALL">All Companies</NativeSelectOption>
                                <NativeSelectOption v-for="c in filters.companyOptions || []" :key="c" :value="c">{{ c }}</NativeSelectOption>
                            </NativeSelect>
                        </div>
                        <div class="space-y-1">
                            <Label for="filter-date-field" class="text-xs">Date Field</Label>
                            <NativeSelect id="filter-date-field" v-model="f.date_field" class="w-full">
                                <NativeSelectOption value="">Any</NativeSelectOption>
                                <NativeSelectOption value="effective_date">Effective Date</NativeSelectOption>
                                <NativeSelectOption value="expiry_date">Expiry Date</NativeSelectOption>
                                <NativeSelectOption value="tanggal_selesai">Tanggal Selesai</NativeSelectOption>
                            </NativeSelect>
                        </div>
                        <div class="space-y-1">
                            <Label for="filter-sort" class="text-xs">Sort</Label>
                            <NativeSelect id="filter-sort" v-model="f.sort" class="w-full">
                                <NativeSelectOption value="default">Default</NativeSelectOption>
                                <NativeSelectOption value="newest">Newest</NativeSelectOption>
                                <NativeSelectOption value="oldest">Oldest</NativeSelectOption>
                                <NativeSelectOption value="deadline_asc">Deadline Soonest</NativeSelectOption>
                                <NativeSelectOption value="deadline_desc">Deadline Latest</NativeSelectOption>
                                <NativeSelectOption value="effective_asc">Effective Soonest</NativeSelectOption>
                                <NativeSelectOption value="effective_desc">Effective Latest</NativeSelectOption>
                                <NativeSelectOption value="completed_desc">Completed Newest</NativeSelectOption>
                            </NativeSelect>
                        </div>
                        <div class="space-y-1">
                            <Label for="filter-date-from" class="text-xs">Date From</Label>
                            <Input id="filter-date-from" v-model="f.date_from" class="w-full" placeholder="dd/mm/yyyy" />
                        </div>
                        <div class="space-y-1">
                            <Label for="filter-date-to" class="text-xs">Date To</Label>
                            <Input id="filter-date-to" v-model="f.date_to" class="w-full" placeholder="dd/mm/yyyy" />
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 border-t px-4 py-3">
                    <div class="flex items-center gap-2 text-sm">
                        <Checkbox
                            id="filter-pending-docno"
                            :model-value="f.pending_docno === '1' || f.pending_docno === true"
                            @update:model-value="(checked) => (f.pending_docno = checked ? '1' : '')"
                        />
                        <Label for="filter-pending-docno" class="font-normal">Pending Doc No Only</Label>
                    </div>
                    <div class="flex items-center gap-2">
                        <Button type="button" variant="outline" @click="reset">Reset</Button>
                        <Button type="submit">Apply Filters</Button>
                    </div>
                </div>
            </form>
        </DropdownMenuContent>
    </DropdownMenu>
</template>
