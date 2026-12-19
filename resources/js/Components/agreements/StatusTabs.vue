<script setup>
defineProps({
    counts: { type: Object, default: () => ({}) },
    active: { type: String, default: 'ALL' },
})
defineEmits(['change'])
</script>

<template>
    <div class="space-y-3">
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <button type="button" class="card text-left" :class="{ 'ring-2 ring-primary': active === 'ALL' }" @click="$emit('change', 'ALL')">
                <div class="card-content py-4"><div class="text-sm text-muted-foreground">All Submission</div><div class="text-2xl font-semibold">{{ counts.countProsesAll ?? 0 }}</div></div>
            </button>
            <button type="button" class="card text-left" :class="{ 'ring-2 ring-primary': active === 'PENGAJUAN' }" @click="$emit('change', 'PENGAJUAN')">
                <div class="card-content py-4"><div class="text-sm text-muted-foreground">Submission</div><div class="text-2xl font-semibold">{{ counts.countPengajuan ?? 0 }}</div></div>
            </button>
            <button type="button" class="card text-left" :class="{ 'ring-2 ring-primary': active === 'BERJALAN' }" @click="$emit('change', 'BERJALAN')">
                <div class="card-content py-4"><div class="text-sm text-muted-foreground">In Progress</div><div class="text-2xl font-semibold">{{ counts.countBerjalan ?? 0 }}</div></div>
            </button>
            <button type="button" class="card text-left" :class="{ 'ring-2 ring-primary': active === 'SELESAI' }" @click="$emit('change', 'SELESAI')">
                <div class="card-content py-4"><div class="text-sm text-muted-foreground">Completed</div><div class="text-2xl font-semibold">{{ counts.countSelesai ?? 0 }}</div></div>
            </button>
        </div>
        <div v-if="counts.countCanceled > 0" class="text-sm text-muted-foreground">
            Canceled: <button type="button" class="underline" @click="$emit('change', 'CANCELED')">{{ counts.countCanceled }}</button>
        </div>
    </div>
</template>
