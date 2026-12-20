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
import { Button } from '@/Components/ui/button'
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/Components/ui/card'
import { Input } from '@/Components/ui/input'

const props = defineProps({
    filters: { type: Object, default: () => ({}) },
    counts: { type: Object, default: () => ({}) },
    stats: { type: Object, default: () => ({}) },
    agreements: { type: Array, default: () => [] },
    departments: { type: Array, default: () => [] },
    pagination: { type: Object, default: () => ({}) },
    isDocumentsResource: { type: Boolean, default: false },
})
const page = usePage()
const permissions = computed(() => page.props.permissions || {})
const authUser = computed(() => page.props.auth?.user || {})
const dashboardGreeting = computed(() => `Selamat Datang, ${authUser.value.nama_lengkap || authUser.value.kode_singkatan || 'User'}!`)
const { f, visit, applyFilters, resetFilters, setProses, setSort, pageHref } = useAgreementFilters(props.filters)

const pctWidth = (value) => `${Math.min(100, Math.max(0, Number(value) || 0))}%`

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
    <div class="space-y-5">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="space-y-1">
                <h1 class="text-2xl font-semibold tracking-tight">{{ isDocumentsResource ? 'Documents' : dashboardGreeting }}</h1>
                <p class="text-sm text-muted-foreground">{{ isDocumentsResource ? 'Manage legal documents, monitor statuses, and track expiry dates.' : 'Selamat datang di Dashboard Monitoring Sistem Arsip Legal' }}</p>
            </div>
            <div v-if="isDocumentsResource" class="flex flex-wrap gap-2">
                <Button as-child>
                    <Link href="/create">+ Add New Document</Link>
                </Button>
                <Button v-if="permissions.canManageDepartments" type="button" variant="outline" @click="openModal('department')">+ Add Department</Button>
            </div>
        </div>

        <Card class="gap-0 overflow-hidden py-0" aria-labelledby="overview-heading">
            <CardHeader class="border-b px-4 py-4 md:px-5">
                <CardTitle id="overview-heading" class="text-sm font-semibold">Overview</CardTitle>
                <CardDescription class="text-xs">Process status and expiry health for the current view.</CardDescription>
            </CardHeader>
            <CardContent class="p-0">
                <div class="p-4 md:p-5">
                    <StatusTabs :counts="counts" :active="f.proses" @change="setProses" />
                </div>
                <div v-if="isDocumentsResource" class="grid grid-cols-2 gap-px border-t bg-border px-0 md:grid-cols-5">
                    <div class="bg-background p-4">
                        <div class="text-xs font-medium text-muted-foreground">Total documents</div>
                        <div class="mt-2 text-2xl font-semibold tabular-nums">{{ stats.statTotal ?? 0 }}</div>
                        <div class="mt-2 text-xs text-muted-foreground">Visible in this view</div>
                    </div>
                    <div class="bg-background p-4">
                        <div class="flex items-baseline justify-between gap-2">
                            <span class="text-xs font-medium text-muted-foreground">Safe</span>
                            <span class="text-xs tabular-nums text-muted-foreground">{{ stats.pctSafe ?? 0 }}%</span>
                        </div>
                        <div class="mt-2 text-2xl font-semibold tabular-nums">{{ stats.statSafe ?? 0 }}</div>
                        <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-muted" aria-hidden="true">
                            <div class="h-full rounded-full bg-emerald-500" :style="{ width: pctWidth(stats.pctSafe) }"></div>
                        </div>
                    </div>
                    <div class="bg-background p-4">
                        <div class="flex items-baseline justify-between gap-2">
                            <span class="text-xs font-medium text-muted-foreground">Deadline</span>
                            <span class="text-xs tabular-nums text-muted-foreground">{{ stats.pctDeadline ?? 0 }}%</span>
                        </div>
                        <div class="mt-2 text-2xl font-semibold tabular-nums">{{ stats.statDeadline ?? 0 }}</div>
                        <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-muted" aria-hidden="true">
                            <div class="h-full rounded-full bg-amber-500" :style="{ width: pctWidth(stats.pctDeadline) }"></div>
                        </div>
                    </div>
                    <div class="bg-background p-4">
                        <div class="flex items-baseline justify-between gap-2">
                            <span class="text-xs font-medium text-muted-foreground">Urgent</span>
                            <span class="text-xs tabular-nums text-muted-foreground">{{ stats.pctUrgent ?? 0 }}%</span>
                        </div>
                        <div class="mt-2 text-2xl font-semibold tabular-nums">{{ stats.statUrgent ?? 0 }}</div>
                        <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-muted" aria-hidden="true">
                            <div class="h-full rounded-full bg-orange-500" :style="{ width: pctWidth(stats.pctUrgent) }"></div>
                        </div>
                    </div>
                    <div class="col-span-2 bg-background p-4 md:col-span-1">
                        <div class="flex items-baseline justify-between gap-2">
                            <span class="text-xs font-medium text-muted-foreground">Expired</span>
                            <span class="text-xs tabular-nums text-muted-foreground">{{ stats.pctExpired ?? 0 }}%</span>
                        </div>
                        <div class="mt-2 text-2xl font-semibold tabular-nums">{{ stats.statExpired ?? 0 }}</div>
                        <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-muted" aria-hidden="true">
                            <div class="h-full rounded-full bg-red-500" :style="{ width: pctWidth(stats.pctExpired) }"></div>
                        </div>
                    </div>
                </div>
            </CardContent>
        </Card>

        <AgreementTable
            v-model:selected-ids="selectedIds"
            :agreements="agreements"
            :can-manage-departments="!!permissions.canManageDepartments"
            :can-fill-document-number="!!permissions.canFillDocumentNumber"
            :sort="f.sort"
            :dir="f.dir"
            @sort="setSort"
            @open-status="(row) => openModal('status', row)"
            @open-note="(row) => openModal('note', row)"
            @open-draft="(row) => openModal('draft', row)"
            @open-docno="(row) => openModal('docno', row)"
        >
            <template #toolbar>
                <div class="flex flex-wrap items-center justify-between gap-3 border-b px-4 py-3 md:px-5">
                    <div class="flex flex-wrap items-center gap-3">
                        <div>
                            <h2 class="text-sm font-semibold">Documents</h2>
                            <p class="text-xs text-muted-foreground">{{ pagination.total ?? agreements.length }} document(s) · Page {{ pagination.currentPage ?? 1 }} of {{ pagination.totalPages ?? 1 }}</p>
                        </div>
                        <Button v-if="selectedIds.length" type="button" variant="destructive" size="sm" @click="bulkDelete">Delete Selected ({{ selectedIds.length }})</Button>
                    </div>
                    <div class="flex w-full flex-wrap items-center justify-end gap-2 sm:w-auto">
                        <form class="relative w-full sm:w-64 md:w-80" role="search" @submit.prevent="applyFilters">
                            <svg class="pointer-events-none absolute left-2.5 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8" /><path d="m21 21-4.3-4.3" /></svg>
                            <Input v-model="f.q" type="search" name="q" class="w-full pl-8" placeholder="Document no, title, customer..." aria-label="Search documents" />
                        </form>
                        <FilterBar :f="f" :filters="filters" :departments="departments" @apply="applyFilters" @reset="resetFilters" />
                    </div>
                </div>
            </template>
        </AgreementTable>

        <nav v-if="(pagination.totalPages || 1) > 1" class="flex flex-wrap items-center gap-1" aria-label="Pagination">
            <Button
                v-for="p in pagination.totalPages"
                :key="p"
                as-child
                :variant="p === pagination.currentPage ? 'default' : 'outline'"
                size="sm"
            >
                <Link :href="pageHref(p)">{{ p }}</Link>
            </Button>
        </nav>

        <NoteModal :open="activeModal === 'note'" :row="currentRow" @close="closeModal" />
        <StatusModal :open="activeModal === 'status'" :row="currentRow" :status-choices="statusChoices" @close="closeModal" />
        <FillDocNoModal :open="activeModal === 'docno'" :row="currentRow" @close="closeModal" />
        <DraftingDatesModal :open="activeModal === 'draft'" :row="currentRow" @close="closeModal" />
        <AddDepartmentModal :open="activeModal === 'department'" @close="closeModal" />
    </div>
</template>
