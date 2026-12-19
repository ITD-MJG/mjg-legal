<script setup>
defineProps({ histories: { type: Array, default: () => [] } })
</script>

<template>
    <div class="card-content overflow-x-auto">
        <table class="table w-full text-sm">
            <thead><tr class="border-b text-left"><th class="p-2">Date</th><th class="p-2">By</th><th class="p-2">Action</th><th class="p-2">Note</th></tr></thead>
            <tbody>
                <tr v-for="h in histories" :key="h.id" class="border-b align-top">
                    <td class="p-2">{{ h.tanggal_input || h.created_at }}</td>
                    <td class="p-2">{{ h.kode_singkatan }}</td>
                    <td class="p-2">{{ h.aksi }}</td>
                    <td class="p-2 whitespace-pre-wrap">{{ h.catatan }}</td>
                </tr>
                <tr v-if="!histories.length"><td colspan="4" class="p-4 text-center text-muted-foreground">No history yet.</td></tr>
            </tbody>
        </table>
    </div>
</template>
