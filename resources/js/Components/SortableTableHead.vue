<script setup>
import { computed } from 'vue'
import { ArrowDownIcon, ArrowUpIcon, ChevronsUpDownIcon } from '@lucide/vue'
import { TableHead } from '@/Components/ui/table'

const props = defineProps({
    label: { type: String, required: true },
    column: { type: String, required: true },
    sort: { type: String, default: '' },
    dir: { type: String, default: 'asc' },
    class: { type: String, default: '' },
})
const emit = defineEmits(['sort'])
const active = computed(() => props.sort === props.column)
const ariaSort = computed(() => (active.value ? (props.dir === 'desc' ? 'descending' : 'ascending') : 'none'))
const nextDir = computed(() => (active.value && props.dir === 'asc' ? 'desc' : 'asc'))
</script>

<template>
    <TableHead :class="props.class" :aria-sort="ariaSort">
        <button
            type="button"
            class="inline-flex items-center gap-1 rounded-sm text-left font-medium hover:text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
            @click="emit('sort', { column: props.column, direction: nextDir })"
        >
            <span>{{ label }}</span>
            <ArrowUpIcon v-if="active && props.dir === 'asc'" class="size-3.5 shrink-0" aria-hidden="true" />
            <ArrowDownIcon v-else-if="active && props.dir === 'desc'" class="size-3.5 shrink-0" aria-hidden="true" />
            <ChevronsUpDownIcon v-else class="size-3.5 shrink-0 opacity-50" aria-hidden="true" />
        </button>
    </TableHead>
</template>
