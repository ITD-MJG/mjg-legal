<script setup>
import { computed, ref } from 'vue'

const props = defineProps({
    f: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
    departments: { type: Array, default: () => [] },
})
const emit = defineEmits(['apply', 'reset'])

const trigger = ref(null)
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

const closeDropdown = () => {
    if (trigger.value?.getAttribute('aria-expanded') === 'true') trigger.value.click()
}
const apply = () => {
    closeDropdown()
    emit('apply')
}
const reset = () => {
    closeDropdown()
    emit('reset')
}
</script>

<template>
    <div class="popover">
        <button
            ref="trigger"
            id="filter-trigger"
            type="button"
            class="btn"
            data-variant="outline"
            aria-controls="filter-popover"
            aria-expanded="false"
            :aria-label="activeFilterCount ? `Filter (${activeFilterCount} active)` : 'Filter'"
        >
            <svg class="size-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3" /></svg>
            <span>Filter</span>
            <span v-if="activeFilterCount" class="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-muted px-1.5 text-xs font-medium tabular-nums">{{ activeFilterCount }}</span>
        </button>

        <div
            id="filter-popover"
            data-popover
            data-align="end"
            aria-hidden="true"
            inert
            class="w-[min(40rem,calc(100vw-3.5rem))] overflow-hidden p-0 shadow-lg"
        >
            <form class="flex flex-col" @submit.prevent="apply">
                <div class="border-b px-4 py-3">
                    <h2 class="text-sm font-semibold">Filters</h2>
                    <p class="text-xs text-muted-foreground">Narrow the dashboard by department, status, or date range.</p>
                </div>

                <div class="max-h-[min(65vh,32rem)] space-y-4 overflow-y-auto p-4">
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="space-y-1">
                            <label class="label text-xs">Filter Department:</label>
                            <select v-model="f.dept" class="select w-full">
                                <option value="ALL">All Departments</option>
                                <option v-for="d in departments" :key="d.kode_dept" :value="d.kode_dept">{{ d.kode_dept }}</option>
                            </select>
                        </div>
                        <div class="space-y-1">
                            <label class="label text-xs">Document Type</label>
                            <select v-model="f.doc_type" class="select w-full">
                                <option value="ALL">All Types</option>
                                <option value="COOPERATION">Cooperation Agreement</option>
                                <option value="COMPANY">Original Company Doc</option>
                                <option value="PRINCIPAL">Principal Document</option>
                                <option value="DRAFTING_REVIEW">Drafting / Review Log</option>
                            </select>
                        </div>
                        <div class="space-y-1">
                            <label class="label text-xs">Status</label>
                            <select v-model="f.status" class="select w-full">
                                <option value="ALL">All Status</option>
                                <option value="EXPIRED">Expired</option>
                                <option value="H90_60">H-90 to H-60</option>
                                <option value="H30_14">H-30 to H-14</option>
                                <option value="H7_3">H-7 to H-3</option>
                                <option value="DEADLINE_ALL">Deadline (H-90 to H-0)</option>
                                <option value="ACTIVE">Active / No Expiry</option>
                            </select>
                        </div>
                        <div class="space-y-1">
                            <label class="label text-xs">Company</label>
                            <select v-model="f.company" class="select w-full">
                                <option value="ALL">All Companies</option>
                                <option v-for="c in filters.companyOptions || []" :key="c" :value="c">{{ c }}</option>
                            </select>
                        </div>
                        <div class="space-y-1">
                            <label class="label text-xs">Date Field</label>
                            <select v-model="f.date_field" class="select w-full">
                                <option value="">Any</option>
                                <option value="effective_date">Effective Date</option>
                                <option value="expiry_date">Expiry Date</option>
                                <option value="tanggal_selesai">Tanggal Selesai</option>
                            </select>
                        </div>
                        <div class="space-y-1">
                            <label class="label text-xs">Sort</label>
                            <select v-model="f.sort" class="select w-full">
                                <option value="default">Default</option>
                                <option value="newest">Newest</option>
                                <option value="oldest">Oldest</option>
                                <option value="deadline_asc">Deadline Soonest</option>
                                <option value="deadline_desc">Deadline Latest</option>
                                <option value="effective_asc">Effective Soonest</option>
                                <option value="effective_desc">Effective Latest</option>
                                <option value="completed_desc">Completed Newest</option>
                            </select>
                        </div>
                        <div class="space-y-1">
                            <label class="label text-xs">Date From</label>
                            <input v-model="f.date_from" class="input w-full" placeholder="dd/mm/yyyy" />
                        </div>
                        <div class="space-y-1">
                            <label class="label text-xs">Date To</label>
                            <input v-model="f.date_to" class="input w-full" placeholder="dd/mm/yyyy" />
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 border-t px-4 py-3">
                    <label class="flex items-center gap-2 text-sm">
                        <input v-model="f.pending_docno" type="checkbox" class="input" true-value="1" false-value="" />
                        Pending Doc No Only
                    </label>
                    <div class="flex items-center gap-2">
                        <button type="button" class="btn" data-variant="outline" @click="reset">Reset</button>
                        <button type="submit" class="btn">Apply Filters</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</template>
