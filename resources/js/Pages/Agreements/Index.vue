<script setup>
import { computed, ref } from 'vue'
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import { useAgreementFilters } from '../../composables/useAgreementFilters'
import StatusTabs from '../../Components/agreements/StatusTabs.vue'
import FilterBar from '../../Components/agreements/FilterBar.vue'
import AgreementTable from '../../Components/agreements/AgreementTable.vue'
import StatusModal from '../../Components/agreements/StatusModal.vue'
import NoteModal from '../../Components/agreements/NoteModal.vue'
import DraftingDatesModal from '../../Components/agreements/DraftingDatesModal.vue'
import FillDocNoModal from '../../Components/agreements/FillDocNoModal.vue'
import AddDepartmentModal from '../../Components/agreements/AddDepartmentModal.vue'

const props = defineProps({
    filters: { type: Object, default: () => ({}) },
    counts: { type: Object, default: () => ({}) },
    stats: { type: Object, default: () => ({}) },
    agreements: { type: Array, default: () => [] },
    departments: { type: Array, default: () => [] },
    pagination: { type: Object, default: () => ({}) },
})
const page = usePage()
const permissions = computed(() => page.props.permissions || {})
const { f, visit, applyFilters, resetFilters, setProses, pageHref } = useAgreementFilters(props.filters)

const selectedIds = ref([])
const bulkDelete = () => {
    if (!selectedIds.value.length || !window.confirm(`Delete ${selectedIds.value.length} selected document(s)?`)) return
    router.post('/agreements/bulk-delete', { agreement_ids: selectedIds.value }, { preserveScroll: true, onSuccess: () => { selectedIds.value = [] } })
}

const activeModal = ref(null)
const currentRow = ref(null)
const openModal = (name, row = null) => { currentRow.value = row; activeModal.value = name }
const closeModal = () => { activeModal.value = null; currentRow.value = null }
const statusChoices = computed(() => currentRow.value?.doc_type === 'DRAFTING_REVIEW'
    ? ['PENGAJUAN', 'BERJALAN', 'SELESAI', 'CANCELED']
    : ['PENGAJUAN', 'BERJALAN', 'SELESAI'])
</script>

<template>
    <Head title="Agreements Dashboard" />
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h1 class="text-2xl font-semibold">Legal Documents Dashboard</h1>
                <p class="text-sm text-muted-foreground">UDD PMI Kota Surabaya — Legal Document System Monitoring</p>
            </div>
            <div class="flex gap-2">
                <Link href="/create" class="btn">+ Add New Document</Link>
                <button v-if="permissions.canManageDepartments" type="button" class="btn" data-variant="outline" @click="openModal('department')">+ Add Department</button>
            </div>
        </div>

        <StatusTabs :counts="counts" :active="f.proses" @change="setProses" />

        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div class="card"><div class="card-content py-3"><div class="text-xs text-muted-foreground">Total</div><div class="text-xl font-semibold">{{ stats.statTotal ?? 0 }}</div></div></div>
            <div class="card"><div class="card-content py-3"><div class="text-xs text-muted-foreground">Safe ({{ stats.pctSafe ?? 0 }}%)</div><div class="text-xl font-semibold">{{ stats.statSafe ?? 0 }}</div></div></div>
            <div class="card"><div class="card-content py-3"><div class="text-xs text-muted-foreground">Deadline ({{ stats.pctDeadline ?? 0 }}%)</div><div class="text-xl font-semibold">{{ stats.statDeadline ?? 0 }}</div></div></div>
            <div class="card"><div class="card-content py-3"><div class="text-xs text-muted-foreground">Urgent ({{ stats.pctUrgent ?? 0 }}%) / Expired ({{ stats.pctExpired ?? 0 }}%)</div><div class="text-xl font-semibold">{{ stats.statUrgent ?? 0 }} / {{ stats.statExpired ?? 0 }}</div></div></div>
        </div>

        <FilterBar :f="f" :filters="filters" :departments="departments" @apply="applyFilters" @reset="resetFilters" />

        <div class="flex items-center gap-2">
            <button v-if="selectedIds.length" type="button" class="btn" data-variant="destructive" data-size="sm" @click="bulkDelete">Delete Selected ({{ selectedIds.length }})</button>
            <span class="text-xs text-muted-foreground">{{ pagination.total ?? agreements.length }} document(s) · Page {{ pagination.currentPage ?? 1 }} of {{ pagination.totalPages ?? 1 }}</span>
        </div>

        <AgreementTable
            v-model:selected-ids="selectedIds"
            :agreements="agreements"
            :can-manage-departments="!!permissions.canManageDepartments"
            :can-fill-document-number="!!permissions.canFillDocumentNumber"
            @open-status="(row) => openModal('status', row)"
            @open-note="(row) => openModal('note', row)"
            @open-draft="(row) => openModal('draft', row)"
            @open-docno="(row) => openModal('docno', row)"
        />

        <div v-if="(pagination.totalPages || 1) > 1" class="flex flex-wrap gap-1">
            <Link v-for="p in pagination.totalPages" :key="p" :href="pageHref(p)" class="btn" :data-variant="p === pagination.currentPage ? undefined : 'outline'" data-size="sm">{{ p }}</Link>
        </div>

        <NoteModal :open="activeModal === 'note'" :row="currentRow" @close="closeModal" />
        <StatusModal :open="activeModal === 'status'" :row="currentRow" :status-choices="statusChoices" @close="closeModal" />
        <FillDocNoModal :open="activeModal === 'docno'" :row="currentRow" @close="closeModal" />
        <DraftingDatesModal :open="activeModal === 'draft'" :row="currentRow" @close="closeModal" />
        <AddDepartmentModal :open="activeModal === 'department'" @close="closeModal" />
    </div>
</template>
