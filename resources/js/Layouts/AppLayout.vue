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
const currentPath = computed(() => (page.url || '').split('?')[0])
const isDashboardActive = computed(() => currentPath.value === '/agreements')
const isDocumentsActive = computed(() => currentPath.value.startsWith('/documents'))
const isDepartmentsActive = computed(() => currentPath.value === '/departments' || currentPath.value.startsWith('/departments/'))
const isUsersActive = computed(() => currentPath.value === '/settings/users' || currentPath.value.startsWith('/settings/users/'))
const isRolesActive = computed(() => currentPath.value === '/settings/roles' || currentPath.value.startsWith('/settings/roles/'))
const isPermissionsActive = computed(() => currentPath.value === '/settings/permissions' || currentPath.value.startsWith('/settings/permissions/'))
const userInitials = computed(() => {
    const name = authUser.value?.nama_lengkap || authUser.value?.kode_singkatan || '?'
    return name
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part[0].toUpperCase())
        .join('')
})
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
</script>

<template>
    <div class="min-h-screen bg-muted/20 text-foreground">
        <aside id="sidebar" class="sidebar" data-side="left" aria-hidden="false">
            <nav aria-label="Main navigation">
                <header>
                    <div class="space-y-1.5 px-1 py-1.5">
                        <img src="/assets/img/logo_medquest.png" alt="Medquest" class="h-8 w-auto" />
                        <div class="text-xs text-sidebar-foreground/65">Medquest Legal · Document Monitoring</div>
                    </div>
                </header>

                <section>
                    <div role="group">
                        <h3>Workspace</h3>
                        <ul>
                            <li>
                                <Link
                                    href="/agreements"
                                    data-size="lg"
                                    :aria-current="isDashboardActive ? 'page' : undefined"
                                >
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <rect width="7" height="9" x="3" y="3" rx="1" />
                                        <rect width="7" height="5" x="14" y="3" rx="1" />
                                        <rect width="7" height="9" x="14" y="12" rx="1" />
                                        <rect width="7" height="5" x="3" y="16" rx="1" />
                                    </svg>
                                    <span>Dashboard</span>
                                    <span
                                        v-if="isSuperadmin && layout.pendingDraftingDocNoCount > 0"
                                        class="badge ml-auto"
                                        data-variant="destructive"
                                    >{{ layout.pendingDraftingDocNoCount }}</span>
                                </Link>
                            </li>
                            <li>
                                <Link
                                    href="/documents"
                                    :aria-current="isDocumentsActive ? 'page' : undefined"
                                >
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z" />
                                        <path d="M14 2v4a2 2 0 0 0 2 2h4" />
                                        <path d="M10 9H8" />
                                        <path d="M16 13H8" />
                                        <path d="M16 17H8" />
                                    </svg>
                                    <span>Documents</span>
                                </Link>
                            </li>
                            <li>
                                <Link
                                    href="/departments"
                                    :aria-current="isDepartmentsActive ? 'page' : undefined"
                                >
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <rect width="16" height="20" x="4" y="2" rx="2" ry="2" />
                                        <path d="M9 22v-4h6v4" />
                                        <path d="M8 6h.01" />
                                        <path d="M16 6h.01" />
                                        <path d="M12 6h.01" />
                                        <path d="M12 10h.01" />
                                        <path d="M12 14h.01" />
                                        <path d="M16 10h.01" />
                                        <path d="M16 14h.01" />
                                        <path d="M8 10h.01" />
                                        <path d="M8 14h.01" />
                                    </svg>
                                    <span>Departments</span>
                                </Link>
                            </li>
                        </ul>
                    </div>

                    <div v-if="permissions.canManageUsers" role="group">
                        <h3>Settings</h3>
                        <ul>
                            <li>
                                <Link
                                    href="/settings/users"
                                    :aria-current="isUsersActive ? 'page' : undefined"
                                >
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                                        <circle cx="9" cy="7" r="4" />
                                        <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
                                        <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                                    </svg>
                                    <span>Users</span>
                                </Link>
                            </li>
                            <li>
                                <Link
                                    href="/settings/roles"
                                    :aria-current="isRolesActive ? 'page' : undefined"
                                >
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z" />
                                    </svg>
                                    <span>Roles</span>
                                </Link>
                            </li>
                            <li>
                                <Link
                                    href="/settings/permissions"
                                    :aria-current="isPermissionsActive ? 'page' : undefined"
                                >
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="m15.5 7.5 2.3 2.3a1 1 0 0 0 1.4 0l2.1-2.1a1 1 0 0 0 0-1.4L19 4" />
                                        <path d="m21 2-9.6 9.6" />
                                        <circle cx="7.5" cy="15.5" r="5.5" />
                                    </svg>
                                    <span>Permissions</span>
                                </Link>
                            </li>
                        </ul>
                    </div>
                </section>

                <footer>
                    <div v-if="authUser" class="border-t border-sidebar-border/60 px-1 pt-2">
                        <div class="flex items-center gap-2.5 py-1">
                            <div class="flex size-8 shrink-0 items-center justify-center rounded-full bg-sidebar-primary text-xs font-semibold text-sidebar-primary-foreground">
                                {{ userInitials }}
                            </div>
                            <div class="min-w-0">
                                <div class="truncate text-sm font-medium">{{ authUser.nama_lengkap }}</div>
                                <div class="truncate text-xs text-sidebar-foreground/65">Code: {{ authUser.kode_singkatan }}</div>
                            </div>
                        </div>
                        <div class="mt-1 grid gap-1.5">
                            <button type="button" class="btn w-full" data-variant="outline" data-size="sm" @click="showPasswordModal = true">Change My Password</button>
                            <button type="button" class="btn w-full" data-variant="ghost" data-size="sm" @click="logout">Log Out</button>
                        </div>
                    </div>
                </footer>
            </nav>
        </aside>

        <div class="app-shell flex min-h-screen min-w-0 flex-col">
            <header class="sticky top-0 z-30 border-b bg-background">
                <div class="app-header-inner mx-auto flex h-16 w-full max-w-[1440px] items-center justify-end gap-3 pl-4 pr-4 md:pl-0 md:pr-6">
                    <div class="flex items-center gap-2">
                        <ThemeSwitcher />
                    </div>
                </div>
            </header>

            <main class="app-main mx-auto w-full min-w-0 max-w-[1440px] flex-1 space-y-5 py-5 pl-4 pr-4 md:py-6 md:pl-0 md:pr-6">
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
