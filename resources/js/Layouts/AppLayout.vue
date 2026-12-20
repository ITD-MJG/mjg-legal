<script setup>
import { computed, ref } from 'vue'
import { Link, router, usePage } from '@inertiajs/vue3'
import { Scale } from '@lucide/vue'
import ThemeSwitcher from '@/Components/ThemeSwitcher.vue'
import FlashMessage from '@/Components/FlashMessage.vue'
import Modal from '@/Components/Modal.vue'
import { Button } from '@/Components/ui/button'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarGroup,
    SidebarHeader,
    SidebarInset,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarMenuSub,
    SidebarMenuSubButton,
    SidebarMenuSubItem,
    SidebarProvider,
} from '@/Components/ui/sidebar'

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
    <SidebarProvider class="bg-muted/20 text-foreground">
        <Sidebar collapsible="none" class="sticky top-0 hidden h-svh shrink-0 border-r md:flex">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" as-child>
                            <Link href="/agreements">
                                <div class="flex aspect-square size-8 shrink-0 items-center justify-center rounded-lg bg-[#101399] text-white">
                                    <Scale class="size-4" />
                                </div>
                                <div class="flex flex-col gap-0.5 leading-none">
                                    <span class="font-medium">Medquest Legal</span>
                                    <span class="text-xs text-sidebar-foreground/65">Document Monitoring</span>
                                </div>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <SidebarGroup>
                    <SidebarMenu>
                        <SidebarMenuItem>
                            <SidebarMenuButton as-child>
                                <Link href="/agreements" class="font-medium">Workspace</Link>
                            </SidebarMenuButton>
                            <SidebarMenuSub>
                                <SidebarMenuSubItem>
                                    <SidebarMenuSubButton as-child :is-active="isDashboardActive">
                                        <Link href="/agreements" :aria-current="isDashboardActive ? 'page' : undefined">
                                            <span>Dashboard</span>
                                            <div
                                                v-if="isSuperadmin && layout.pendingDraftingDocNoCount > 0"
                                                class="ml-auto inline-flex h-5 min-w-5 shrink-0 items-center justify-center rounded-md bg-sidebar-primary px-1 text-[11px] font-medium tabular-nums text-sidebar-primary-foreground"
                                            >
                                                {{ layout.pendingDraftingDocNoCount }}
                                            </div>
                                        </Link>
                                    </SidebarMenuSubButton>
                                </SidebarMenuSubItem>
                                <SidebarMenuSubItem>
                                    <SidebarMenuSubButton as-child :is-active="isDocumentsActive">
                                        <Link href="/documents" :aria-current="isDocumentsActive ? 'page' : undefined">
                                            <span>Documents</span>
                                        </Link>
                                    </SidebarMenuSubButton>
                                </SidebarMenuSubItem>
                                <SidebarMenuSubItem>
                                    <SidebarMenuSubButton as-child :is-active="isDepartmentsActive">
                                        <Link href="/departments" :aria-current="isDepartmentsActive ? 'page' : undefined">
                                            <span>Departments</span>
                                        </Link>
                                    </SidebarMenuSubButton>
                                </SidebarMenuSubItem>
                            </SidebarMenuSub>
                        </SidebarMenuItem>

                        <SidebarMenuItem v-if="permissions.canManageUsers">
                            <SidebarMenuButton as-child>
                                <Link href="/settings/users" class="font-medium">Settings</Link>
                            </SidebarMenuButton>
                            <SidebarMenuSub>
                                <SidebarMenuSubItem>
                                    <SidebarMenuSubButton as-child :is-active="isUsersActive">
                                        <Link href="/settings/users" :aria-current="isUsersActive ? 'page' : undefined">
                                            <span>Users</span>
                                        </Link>
                                    </SidebarMenuSubButton>
                                </SidebarMenuSubItem>
                                <SidebarMenuSubItem>
                                    <SidebarMenuSubButton as-child :is-active="isRolesActive">
                                        <Link href="/settings/roles" :aria-current="isRolesActive ? 'page' : undefined">
                                            <span>Roles</span>
                                        </Link>
                                    </SidebarMenuSubButton>
                                </SidebarMenuSubItem>
                                <SidebarMenuSubItem>
                                    <SidebarMenuSubButton as-child :is-active="isPermissionsActive">
                                        <Link href="/settings/permissions" :aria-current="isPermissionsActive ? 'page' : undefined">
                                            <span>Permissions</span>
                                        </Link>
                                    </SidebarMenuSubButton>
                                </SidebarMenuSubItem>
                            </SidebarMenuSub>
                        </SidebarMenuItem>
                    </SidebarMenu>
                </SidebarGroup>
            </SidebarContent>

            <SidebarFooter v-if="authUser" class="border-t p-3">
                <div class="flex items-center gap-2.5 py-1">
                    <div class="flex size-8 shrink-0 items-center justify-center rounded-full bg-sidebar-primary text-xs font-semibold text-sidebar-primary-foreground">
                        {{ userInitials }}
                    </div>
                    <div class="min-w-0">
                        <div class="truncate text-sm font-medium">{{ authUser.nama_lengkap }}</div>
                        <div class="truncate text-xs text-sidebar-foreground/65">Code: {{ authUser.kode_singkatan }}</div>
                    </div>
                </div>
                <div class="grid gap-1.5">
                    <Button type="button" variant="outline" size="sm" class="w-full" @click="showPasswordModal = true">
                        Change My Password
                    </Button>
                    <Button type="button" variant="ghost" size="sm" class="w-full" @click="logout">
                        Log Out
                    </Button>
                </div>
            </SidebarFooter>
        </Sidebar>

        <SidebarInset class="min-w-0 bg-muted/20">
            <header class="sticky top-0 z-30 border-b bg-background">
                <div class="mx-auto flex h-16 w-full max-w-[1440px] items-center justify-end gap-3 pl-4 pr-4 md:pl-0 md:pr-6">
                    <ThemeSwitcher />
                </div>
            </header>

            <div class="app-main mx-auto w-full min-w-0 max-w-[1440px] flex-1 space-y-5 py-5 pl-4 pr-4 md:py-6 md:pl-0 md:pr-6">
                <FlashMessage />
                <slot />
            </div>
        </SidebarInset>

        <Modal :open="showPasswordModal" title="Change My Password" @close="showPasswordModal = false">
            <form class="space-y-4" @submit.prevent="submitPassword">
                <div class="space-y-2">
                    <Label for="current_password">Current Password</Label>
                    <Input id="current_password" v-model="passwordForm.current_password" type="password" required />
                </div>
                <div class="space-y-2">
                    <Label for="new_password">New Password</Label>
                    <Input id="new_password" v-model="passwordForm.new_password" type="password" required />
                </div>
                <div class="space-y-2">
                    <Label for="confirm_password">Confirm New Password</Label>
                    <Input id="confirm_password" v-model="passwordForm.confirm_password" type="password" required />
                </div>
                <div class="flex justify-end gap-2">
                    <Button type="button" variant="outline" @click="showPasswordModal = false">Cancel</Button>
                    <Button type="submit">Save Password</Button>
                </div>
            </form>
        </Modal>
    </SidebarProvider>
</template>
