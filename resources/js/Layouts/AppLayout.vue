<script setup>
import { computed, ref } from 'vue'
import { Link, router, usePage } from '@inertiajs/vue3'
import ThemeSwitcher from '../Components/ThemeSwitcher.vue'
import FlashMessage from '../Components/FlashMessage.vue'
import Modal from '../Components/Modal.vue'

const page = usePage()
const authUser = computed(() => page.props.auth?.user || null)
const permissions = computed(() => page.props.permissions || {})
const layout = computed(() => page.props.layout || {})
const showPasswordModal = ref(false)
const passwordForm = ref({ current_password: '', new_password: '', confirm_password: '' })

const isSuperadmin = computed(() => !!permissions.value.isSuperadmin)
const isStrictSuperadmin = computed(() => !!permissions.value.isStrictSuperadmin)
const canImport = computed(() => permissions.value.canImport !== false)
const deptCount = (code) => layout.value.userDeptCounts?.[code] ?? 0
const navQuery = (params = {}) => {
    const search = new URLSearchParams()
    Object.entries(params).forEach(([key, value]) => {
        if (value !== undefined && value !== null && value !== '') search.set(key, value)
    })
    const qs = search.toString()
    return qs ? `?${qs}` : ''
}
const deptHref = (code) => `/agreements${navQuery({ dept: code })}`
const submitPassword = () => {
    router.post('/change-password', passwordForm.value, {
        preserveScroll: true,
        onSuccess: () => {
            showPasswordModal.value = false
            passwordForm.value = { current_password: '', new_password: '', confirm_password: '' }
        },
    })
}
const logout = () => router.post('/logout')
const toggleSidebar = () => document.getElementById('sidebar')?.toggle()
</script>

<template>
    <div class="flex min-h-screen bg-muted/20 text-foreground">
        <aside id="sidebar" class="sidebar w-72 shrink-0 border-r bg-background" data-side="left" aria-hidden="false">
            <div class="flex h-full flex-col gap-4 p-4">
                <div class="flex items-center gap-2 px-2 py-1 font-semibold">
                    <img src="/assets/img/logo_medquest.png" alt="Medquest" class="h-8 w-auto" />
                    <span>Medquest Legal</span>
                </div>

                <nav class="flex-1 space-y-4 overflow-y-auto text-sm">
                    <div>
                        <div class="px-2 pb-1 text-xs font-semibold uppercase tracking-wide text-muted-foreground">Internal Menu</div>
                        <ul class="space-y-1">
                            <li>
                                <Link href="/agreements" class="flex items-center justify-between rounded-md px-2 py-1.5 hover:bg-muted" :class="{ 'bg-muted font-medium': layout.currPage === 'agreements' && (layout.currDept === 'ALL' || !layout.currDept) }">
                                    <span>Dashboard</span>
                                    <span v-if="isSuperadmin && layout.pendingDraftingDocNoCount > 0" class="badge" data-variant="destructive">{{ layout.pendingDraftingDocNoCount }}</span>
                                </Link>
                            </li>
                            <li v-for="dept in layout.sidebarDepts || []" :key="dept.kode_dept">
                                <Link :href="deptHref(dept.kode_dept)" class="flex items-center justify-between rounded-md px-2 py-1.5 hover:bg-muted" :class="{ 'bg-muted font-medium': layout.currPage === 'agreements' && layout.currDept === dept.kode_dept }">
                                    <span class="truncate">{{ dept.nama_dept || dept.kode_dept }}</span>
                                    <span v-if="deptCount(dept.kode_dept)" class="badge">{{ deptCount(dept.kode_dept) }}</span>
                                </Link>
                            </li>
                        </ul>
                    </div>

                    <div>
                        <div class="px-2 pb-1 text-xs font-semibold uppercase tracking-wide text-muted-foreground">Actions &amp; Notifications</div>
                        <ul class="space-y-1">
                            <li><Link href="/create" class="block rounded-md px-2 py-1.5 hover:bg-muted">Add Document</Link></li>
                            <li v-if="canImport && !layout.isDraftingReviewUser"><Link href="/import" class="block rounded-md px-2 py-1.5 hover:bg-muted">Import Excel</Link></li>
                            <li><Link href="/export" class="block rounded-md px-2 py-1.5 hover:bg-muted">Export Documents</Link></li>
                            <li>
                                <Link href="/notifications" class="flex items-center justify-between rounded-md px-2 py-1.5 hover:bg-muted">
                                    <span>Deadlines</span>
                                    <span v-if="layout.alertHCount > 0" class="badge" data-variant="destructive">{{ layout.alertHCount }}</span>
                                </Link>
                            </li>
                            <li v-if="isStrictSuperadmin">
                                <Link href="/user-approvals" class="flex items-center justify-between rounded-md px-2 py-1.5 hover:bg-muted">
                                    <span>Account Approvals</span>
                                    <span v-if="layout.pendingApprovalsCount > 0" class="badge" data-variant="destructive">{{ layout.pendingApprovalsCount }}</span>
                                </Link>
                            </li>
                        </ul>
                    </div>
                </nav>

                <div v-if="authUser" class="space-y-3 border-t pt-3 text-sm">
                    <div>
                        <div class="font-medium">{{ authUser.nama_lengkap }}</div>
                        <div class="text-xs text-muted-foreground">Code: {{ authUser.kode_singkatan }}</div>
                        <div class="mt-1 text-xs text-muted-foreground">
                            {{ layout.userTotalDocs ?? 0 }} docs · {{ layout.userPengajuanDocs ?? 0 }} submission · {{ layout.userBerjalanDocs ?? 0 }} in progress · {{ layout.userSelesaiDocs ?? 0 }} completed
                        </div>
                    </div>
                    <div class="flex gap-2">
                        <button type="button" class="btn flex-1" data-variant="outline" data-size="sm" @click="showPasswordModal = true">Change My Password</button>
                    </div>
                    <button type="button" class="btn w-full" data-variant="outline" data-size="sm" @click="logout">Log Out</button>
                </div>
            </div>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="flex items-center gap-3 border-b bg-background px-4 py-3">
                <button type="button" class="btn" data-variant="ghost" data-size="icon-sm" aria-label="Toggle sidebar" @click="toggleSidebar">
                    <svg class="size-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="4" x2="20" y1="12" y2="12" /><line x1="4" x2="20" y1="6" y2="6" /><line x1="4" x2="20" y1="18" y2="18" /></svg>
                </button>
                <form action="/agreements" method="get" class="flex min-w-0 flex-1 items-center gap-2">
                    <input type="hidden" name="dept" :value="layout.currDept || 'ALL'" />
                    <input type="hidden" name="doc_type" :value="layout.currDocType || 'ALL'" />
                    <input type="search" name="q" class="input h-9 max-w-md" placeholder="Search Documents" :value="layout.searchQuery || ''" />
                </form>
                <ThemeSwitcher />
            </header>

            <main class="min-w-0 flex-1 space-y-4 p-4 md:p-6">
                <FlashMessage />
                <slot />
            </main>
        </div>

        <Modal :open="showPasswordModal" title="Change My Password" @close="showPasswordModal = false">
            <form class="space-y-3" @submit.prevent="submitPassword">
                <div class="space-y-1">
                    <label class="label" for="current_password">Current Password</label>
                    <input id="current_password" v-model="passwordForm.current_password" type="password" class="input w-full" required />
                </div>
                <div class="space-y-1">
                    <label class="label" for="new_password">New Password</label>
                    <input id="new_password" v-model="passwordForm.new_password" type="password" class="input w-full" required />
                </div>
                <div class="space-y-1">
                    <label class="label" for="confirm_password">Confirm New Password</label>
                    <input id="confirm_password" v-model="passwordForm.confirm_password" type="password" class="input w-full" required />
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" class="btn" data-variant="outline" @click="showPasswordModal = false">Cancel</button>
                    <button type="submit" class="btn">Save Password</button>
                </div>
            </form>
        </Modal>
    </div>
</template>
