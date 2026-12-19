<script setup>
defineProps({
    f: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
    departments: { type: Array, default: () => [] },
})
defineEmits(['apply', 'reset'])
</script>

<template>
    <form class="card" @submit.prevent="$emit('apply')">
        <div class="card-content grid gap-3 p-4 md:grid-cols-4 lg:grid-cols-6">
            <div class="space-y-1">
                <label class="label text-xs">Filter Department:</label>
                <select v-model="f.dept" class="select w-full"><option value="ALL">All Departments</option><option v-for="d in departments" :key="d.kode_dept" :value="d.kode_dept">{{ d.kode_dept }}</option></select>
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
            <div class="space-y-1"><label class="label text-xs">Date From</label><input v-model="f.date_from" class="input w-full" placeholder="dd/mm/yyyy" /></div>
            <div class="space-y-1"><label class="label text-xs">Date To</label><input v-model="f.date_to" class="input w-full" placeholder="dd/mm/yyyy" /></div>
            <div class="space-y-1 md:col-span-2"><label class="label text-xs">Search</label><input v-model="f.q" type="search" class="input w-full" placeholder="Document no, title, customer..." /></div>
            <label class="flex items-center gap-2 pt-5 text-sm"><input v-model="f.pending_docno" type="checkbox" true-value="1" false-value="" /> Pending Doc No Only</label>
            <div class="flex items-end gap-2">
                <button type="submit" class="btn w-full">Apply Filters</button>
                <button type="button" class="btn" data-variant="outline" @click="$emit('reset')">Reset</button>
            </div>
        </div>
    </form>
</template>
