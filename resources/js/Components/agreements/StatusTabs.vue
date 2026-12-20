<script setup>
import { Tabs, TabsList, TabsTrigger } from '@/Components/ui/tabs'

defineProps({
    counts: { type: Object, default: () => ({}) },
    active: { type: String, default: 'ALL' },
})
defineEmits(['change'])

const tabs = [
    { key: 'ALL', label: 'All Submission', countKey: 'countProsesAll' },
    { key: 'PENGAJUAN', label: 'Submission', countKey: 'countPengajuan' },
    { key: 'BERJALAN', label: 'In Progress', countKey: 'countBerjalan' },
    { key: 'SELESAI', label: 'Completed', countKey: 'countSelesai' },
]
</script>

<template>
    <div class="space-y-2.5">
        <Tabs :model-value="active" @update:model-value="$emit('change', $event)">
            <TabsList
                class="grid h-auto w-full grid-cols-2 gap-1 rounded-lg bg-muted p-1 sm:grid-cols-4"
                style="height: auto"
                aria-label="Filter by process status"
            >
                <TabsTrigger
                    v-for="tab in tabs"
                    :key="tab.key"
                    :value="tab.key"
                    class="flex min-h-11 items-center justify-between gap-2 rounded-md px-3 py-2 text-left text-sm transition-colors text-muted-foreground hover:bg-background/60 hover:text-foreground data-active:bg-background data-active:font-medium data-active:text-foreground data-active:shadow-sm data-active:ring-1 data-active:ring-border"
                >
                    <span>{{ tab.label }}</span>
                    <span class="font-semibold tabular-nums text-foreground">{{ counts[tab.countKey] ?? 0 }}</span>
                </TabsTrigger>
            </TabsList>
        </Tabs>
        <div v-if="counts.countCanceled > 0" class="flex items-center gap-2 text-sm text-muted-foreground">
            <span>Canceled:</span>
            <button
                type="button"
                class="inline-flex min-h-8 items-center rounded-md border px-2.5 text-xs font-medium tabular-nums transition-colors"
                :class="active === 'CANCELED'
                    ? 'border-destructive/30 bg-destructive/10 text-destructive'
                    : 'bg-background hover:bg-muted'"
                :aria-pressed="active === 'CANCELED'"
                @click="$emit('change', 'CANCELED')"
            >{{ counts.countCanceled }}</button>
        </div>
    </div>
</template>
