<script setup>
import { computed } from 'vue'
import { CheckCircle2, CircleX, Clock, Layers, Send } from '@lucide/vue'
import { Tabs, TabsList, TabsTrigger } from '@/Components/ui/tabs'

const props = defineProps({
    counts: { type: Object, default: () => ({}) },
    active: { type: String, default: 'ALL' },
})
defineEmits(['change'])

const baseTabs = [
    { key: 'ALL', label: 'All Submission', description: 'All documents in view', countKey: 'countProsesAll', icon: Layers },
    { key: 'PENGAJUAN', label: 'Submission', description: 'Waiting to start', countKey: 'countPengajuan', icon: Send },
    { key: 'BERJALAN', label: 'In Progress', description: 'Currently being processed', countKey: 'countBerjalan', icon: Clock },
    { key: 'SELESAI', label: 'Completed', description: 'Finished documents', countKey: 'countSelesai', icon: CheckCircle2 },
]

const tabs = computed(() => {
    const items = [...baseTabs]
    if ((props.counts.countCanceled ?? 0) > 0) {
        items.push({ key: 'CANCELED', label: 'Canceled', description: 'Canceled documents', countKey: 'countCanceled', icon: CircleX })
    }
    return items
})
</script>

<template>
    <Tabs :model-value="active" @update:model-value="(value) => value && $emit('change', value)">
        <TabsList
            :class="[
                'grid h-auto w-full grid-cols-1 items-stretch justify-start gap-3 rounded-none bg-transparent p-0 sm:grid-cols-2',
                tabs.length > 4 ? 'xl:grid-cols-5' : 'xl:grid-cols-4',
            ]"
            style="height: auto"
            aria-label="Filter by process status"
        >
            <TabsTrigger
                v-for="tab in tabs"
                :key="tab.key"
                :value="tab.key"
                class="group relative flex h-auto min-h-24 w-full flex-1 flex-col items-start justify-between gap-4 rounded-xl border border-border bg-background p-4 text-left text-sm font-normal whitespace-normal text-foreground shadow-xs transition-all hover:border-primary/30 hover:bg-muted/40 hover:text-foreground focus-visible:border-ring focus-visible:ring-2 focus-visible:ring-ring/40 data-active:border-primary data-active:bg-primary/[0.04] data-active:text-foreground data-active:shadow-sm data-active:ring-2 data-active:ring-primary/15 dark:data-active:border-primary dark:data-active:bg-primary/10"
            >
                <span class="flex w-full items-start justify-between gap-3">
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-lg border bg-muted/50 text-muted-foreground transition-colors group-data-active:border-primary/20 group-data-active:bg-primary/10 group-data-active:text-primary">
                        <component :is="tab.icon" class="size-4" />
                    </span>
                    <span class="text-2xl leading-none font-semibold tracking-tight text-foreground tabular-nums">
                        {{ counts[tab.countKey] ?? 0 }}
                    </span>
                </span>
                <span class="min-w-0 space-y-0.5">
                    <span class="block truncate font-medium text-foreground">{{ tab.label }}</span>
                    <span class="block text-xs font-normal text-muted-foreground">{{ tab.description }}</span>
                </span>
            </TabsTrigger>
        </TabsList>
    </Tabs>
</template>
