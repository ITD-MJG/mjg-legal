import { reactive } from 'vue'
import { router } from '@inertiajs/vue3'

export function useAgreementFilters(initial = {}) {
    const f = reactive({
        dept: initial.selectedDept || 'ALL',
        company: initial.selectedCompany || 'ALL',
        status: initial.selectedStatus || 'ALL',
        doc_type: initial.selectedDocType || 'ALL',
        proses: initial.selectedProses || 'ALL',
        date_field: initial.selectedDateField || '',
        date_from: initial.dateFrom || '',
        date_to: initial.dateTo || '',
        q: initial.searchQuery || '',
        sort: initial.selectedSort || 'default',
        dir: initial.selectedDirection || 'asc',
        pending_docno: initial.pendingDocNoOnly ? '1' : '',
    })

    const queryParams = (overrides = {}) => {
        const merged = { ...f, ...overrides }
        const params = {}
        Object.entries(merged).forEach(([key, value]) => {
            if (value !== '' && value !== null && value !== undefined) params[key] = value
        })
        return params
    }

    const visit = (overrides = {}) => router.get('/agreements', queryParams(overrides), { preserveState: true, preserveScroll: true })
    const applyFilters = () => visit({ p: 1 })
    const resetFilters = () => router.get('/agreements')
    const setProses = (proses) => {
        f.proses = proses
        visit({ proses, p: 1 })
    }
    const setSort = ({ column, direction }) => {
        f.sort = column
        f.dir = direction === 'desc' ? 'desc' : 'asc'
        visit({ p: 1 })
    }
    const pageHref = (p) => {
        const params = new URLSearchParams(queryParams({ p }))
        return `/agreements?${params.toString()}`
    }

    return { f, queryParams, visit, applyFilters, resetFilters, setProses, setSort, pageHref }
}
