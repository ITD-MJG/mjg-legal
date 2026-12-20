<script setup>
import { computed, ref } from 'vue'
import { Link, router, usePage } from '@inertiajs/vue3'
import {
    Building,
    Building2,
    ChevronDown,
    ChevronsUpDown,
    FileText,
    KeyRound,
    LayoutGrid,
    LogOut,
    Scale,
    Shield,
    Users,
} from '@lucide/vue'
import ThemeSwitcher from '@/Components/ThemeSwitcher.vue'
import FlashMessage from '@/Components/FlashMessage.vue'
import Modal from '@/Components/Modal.vue'
import { Avatar, AvatarFallback } from '@/Components/ui/avatar'
import { Button } from '@/Components/ui/button'
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuGroup,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/Components/ui/dropdown-menu'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarGroup,
    SidebarGroupContent,
    SidebarGroupLabel,
    SidebarHeader,
    SidebarInset,
    SidebarMenu,
    SidebarMenuBadge,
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
const isCompaniesActive = computed(() => currentPath.value === '/companies' || currentPath.value.startsWith('/companies/'))
const isDepartmentsActive = computed(() => currentPath.value === '/departments' || currentPath.value.startsWith('/departments/'))
const isUsersActive = computed(() => currentPath.value === '/settings/users' || currentPath.value.startsWith('/settings/users/'))
const isRolesActive = computed(() => currentPath.value === '/settings/roles' || currentPath.value.startsWith('/settings/roles/'))
const isPermissionsActive = computed(() => currentPath.value === '/settings/permissions' || currentPath.value.startsWith('/settings/permissions/'))
const openMenuHrefs = ref(isDepartmentsActive.value ? ['/companies'] : [])
const isMenuOpen = (item) => openMenuHrefs.value.includes(item.href)
const toggleMenu = (item) => {
    if (!item.children?.length) return
    openMenuHrefs.value = isMenuOpen(item)
        ? openMenuHrefs.value.filter((href) => href !== item.href)
        : [...openMenuHrefs.value, item.href]
}
const primaryNavigation = computed(() => [
    {
        label: 'Dashboard',
        href: '/agreements',
        icon: LayoutGrid,
        active: isDashboardActive.value,
        badge: isSuperadmin.value && layout.value.pendingDraftingDocNoCount > 0 ? layout.value.pendingDraftingDocNoCount : 0,
    },
    { label: 'Documents', href: '/documents', icon: FileText, active: isDocumentsActive.value, badge: 0 },
    {
        label: 'Companies',
        href: '/companies',
        icon: Building,
        active: isCompaniesActive.value,
        badge: 0,
        children: [
            { label: 'Departments', href: '/departments', icon: Building2, active: isDepartmentsActive.value, badge: 0 },
        ],
    },
])
const settingsNavigation = computed(() => {
    if (!permissions.value.canManageUsers) {
        return []
    }
    return [
        { label: 'Users', href: '/settings/users', icon: Users, active: isUsersActive.value, badge: 0 },
        { label: 'Roles', href: '/settings/roles', icon: Shield, active: isRolesActive.value, badge: 0 },
        { label: 'Permissions', href: '/settings/permissions', icon: KeyRound, active: isPermissionsActive.value, badge: 0 },
    ]
})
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
                                <div class="flex aspect-square size-8 shrink-0 items-center justify-center rounded-lg bg-[#101098] text-white">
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
                <SidebarMenu class="p-2">
                    <SidebarMenuItem v-for="item in primaryNavigation" :key="item.href">
                        <template v-if="item.children?.length">
                            <SidebarMenuButton
                                type="button"
                                :is-active="item.active"
                                :aria-expanded="isMenuOpen(item)"
                                @click="toggleMenu(item)"
                            >
                                <component :is="item.icon" />
                                <span>{{ item.label }}</span>
                                <ChevronDown
                                    class="ml-auto size-4 transition-transform duration-200"
                                    :class="{ 'rotate-180': isMenuOpen(item) }"
                                />
                            </SidebarMenuButton>
                            <SidebarMenuBadge v-if="item.badge > 0" class="text-destructive">
                                {{ item.badge }}
                            </SidebarMenuBadge>
                            <SidebarMenuSub v-show="isMenuOpen(item)">
                                <SidebarMenuSubItem v-for="child in item.children" :key="child.href">
                                    <SidebarMenuSubButton as-child :is-active="child.active">
                                        <Link :href="child.href" :aria-current="child.active ? 'page' : undefined">
                                            <component :is="child.icon" />
                                            <span>{{ child.label }}</span>
                                        </Link>
                                    </SidebarMenuSubButton>
                                </SidebarMenuSubItem>
                            </SidebarMenuSub>
                        </template>
                        <template v-else>
                            <SidebarMenuButton as-child :is-active="item.active">
                                <Link :href="item.href" :aria-current="item.active ? 'page' : undefined">
                                    <component :is="item.icon" />
                                    <span>{{ item.label }}</span>
                                </Link>
                            </SidebarMenuButton>
                            <SidebarMenuBadge v-if="item.badge > 0" class="text-destructive">
                                {{ item.badge }}
                            </SidebarMenuBadge>
                        </template>
                    </SidebarMenuItem>
                </SidebarMenu>
                <SidebarGroup v-if="settingsNavigation.length">
                    <SidebarGroupLabel>Settings</SidebarGroupLabel>
                    <SidebarGroupContent>
                        <SidebarMenu>
                            <SidebarMenuItem v-for="item in settingsNavigation" :key="item.href">
                                <SidebarMenuButton as-child :is-active="item.active">
                                    <Link :href="item.href" :aria-current="item.active ? 'page' : undefined">
                                        <component :is="item.icon" />
                                        <span>{{ item.label }}</span>
                                    </Link>
                                </SidebarMenuButton>
                            </SidebarMenuItem>
                        </SidebarMenu>
                    </SidebarGroupContent>
                </SidebarGroup>
            </SidebarContent>

            <SidebarFooter v-if="authUser" class="border-t">
                <SidebarMenu>
                    <SidebarMenuItem>
                        <DropdownMenu>
                            <DropdownMenuTrigger as-child>
                                <SidebarMenuButton
                                    size="lg"
                                    class="data-[state=open]:bg-sidebar-accent data-[state=open]:text-sidebar-accent-foreground"
                                >
                                    <Avatar class="size-8 rounded-lg">
                                        <AvatarFallback class="rounded-lg">{{ userInitials }}</AvatarFallback>
                                    </Avatar>
                                    <div class="grid flex-1 text-left text-sm leading-tight">
                                        <span class="truncate font-medium">{{ authUser.nama_lengkap }}</span>
                                        <span class="truncate text-xs text-sidebar-foreground/65">
                                            {{ authUser.email || authUser.kode_singkatan }}
                                        </span>
                                    </div>
                                    <ChevronsUpDown class="ml-auto size-4" />
                                </SidebarMenuButton>
                            </DropdownMenuTrigger>
                            <DropdownMenuContent class="min-w-56 rounded-lg" side="top" align="end" :side-offset="4">
                                <DropdownMenuLabel class="p-0 font-normal">
                                    <div class="flex items-center gap-2 px-1 py-1.5 text-left text-sm">
                                        <Avatar class="size-8 rounded-lg">
                                            <AvatarFallback class="rounded-lg">{{ userInitials }}</AvatarFallback>
                                        </Avatar>
                                        <div class="grid flex-1 text-left text-sm leading-tight">
                                            <span class="truncate font-medium">{{ authUser.nama_lengkap }}</span>
                                            <span class="truncate text-xs text-muted-foreground">
                                                {{ authUser.email || authUser.kode_singkatan }}
                                            </span>
                                        </div>
                                    </div>
                                </DropdownMenuLabel>
                                <DropdownMenuSeparator />
                                <DropdownMenuGroup>
                                    <DropdownMenuItem @select="showPasswordModal = true">
                                        <KeyRound />
                                        Change My Password
                                    </DropdownMenuItem>
                                    <DropdownMenuItem @select="logout">
                                        <LogOut />
                                        Log Out
                                    </DropdownMenuItem>
                                </DropdownMenuGroup>
                            </DropdownMenuContent>
                        </DropdownMenu>
                    </SidebarMenuItem>
                </SidebarMenu>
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
