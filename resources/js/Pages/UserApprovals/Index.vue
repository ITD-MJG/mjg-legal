<script setup>
import { computed, reactive, ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import { Badge } from '@/Components/ui/badge'
import { Button } from '@/Components/ui/button'
import { Card, CardContent, CardHeader, CardTitle } from '@/Components/ui/card'
import { Checkbox } from '@/Components/ui/checkbox'
import { Input } from '@/Components/ui/input'
import { Label } from '@/Components/ui/label'
import { NativeSelect, NativeSelectOption } from '@/Components/ui/native-select'
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/Components/ui/table'
import Modal from '../../Components/Modal.vue'

const props = defineProps({
    countPending: { type: Number, default: 0 },
    countApproved: { type: Number, default: 0 },
    countRejected: { type: Number, default: 0 },
    countTotal: { type: Number, default: 0 },
    tab: { type: String, default: 'pending' },
    search: { type: String, default: '' },
    usersList: { type: Array, default: () => [] },
    allDepartments: { type: Array, default: () => [] },
})
const q = ref(props.search || '')
const tabs = computed(() => [
    { key: 'pending', label: 'Pending', count: props.countPending },
    { key: 'approved', label: 'Approved', count: props.countApproved },
    { key: 'rejected', label: 'Rejected', count: props.countRejected },
    { key: 'all', label: 'All', count: props.countTotal },
])
const tabHref = (tab) => {
    const params = new URLSearchParams({ tab })
    if (q.value) params.set('q', q.value)
    return `/user-approvals?${params.toString()}`
}
const applySearch = () => router.get('/user-approvals', { tab: props.tab, q: q.value }, { preserveState: true, preserveScroll: true })

const showCreate = ref(false)
const createForm = reactive({
    nama_lengkap: '', kode_singkatan: '', email: '', departemen: props.allDepartments[0]?.kode_dept || 'ALL',
    role: 'admin', password: '', password_confirm: '',
})
const createAccount = () => router.post('/user-approvals/create-account', { ...createForm }, {
    preserveScroll: true,
    onSuccess: () => {
        showCreate.value = false
        Object.assign(createForm, { nama_lengkap: '', kode_singkatan: '', email: '', departemen: props.allDepartments[0]?.kode_dept || 'ALL', role: 'admin', password: '', password_confirm: '' })
    },
})
const approve = (user) => router.post(`/user-approvals/${user.uuid}/approve`, {}, { preserveScroll: true })
const reject = (user) => router.post(`/user-approvals/${user.uuid}/reject`, {}, { preserveScroll: true })
const remove = (user) => {
    if (!window.confirm(`Delete account ${user.kode_singkatan}?`)) return
    router.post(`/user-approvals/${user.uuid}/delete`, {}, { preserveScroll: true })
}
const roleForm = reactive({})
const setRole = (user) => router.post(`/user-approvals/${user.uuid}/role`, { new_role: roleForm[user.id] || user.role }, { preserveScroll: true })

const deptModalUser = ref(null)
const deptSelection = ref([])
const openDeptModal = (user) => {
    deptModalUser.value = user
    const raw = (user.allowed_departments || '').split(',').map((v) => v.trim().toUpperCase()).filter((v) => v && v !== 'ALL' && v !== 'NONE')
    deptSelection.value = raw.length ? raw : (user.departemen_default && user.departemen_default !== 'ALL' ? user.departemen_default.split(',').map((v) => v.trim().toUpperCase()) : [])
}
const saveDepts = () => {
    router.post(`/user-approvals/${deptModalUser.value.uuid}/departments`, { departments: deptSelection.value }, {
        preserveScroll: true,
        onSuccess: () => { deptModalUser.value = null },
    })
}
const toggleDept = (code, checked) => {
    if (checked) {
        if (!deptSelection.value.includes(code)) deptSelection.value.push(code)
    } else {
        deptSelection.value = deptSelection.value.filter((v) => v !== code)
    }
}
</script>

<template>
    <Head title="Account Approvals" />
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h1 class="text-2xl font-semibold">Account Approvals</h1>
                <p class="text-sm text-muted-foreground">Approve, reject, and manage user accounts.</p>
            </div>
            <Button type="button" @click="showCreate = true">Create New Account</Button>
        </div>

        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <Card><CardContent class="py-3"><div class="text-xs text-muted-foreground">Pending</div><div class="text-2xl font-semibold">{{ countPending }}</div></CardContent></Card>
            <Card><CardContent class="py-3"><div class="text-xs text-muted-foreground">Approved</div><div class="text-2xl font-semibold">{{ countApproved }}</div></CardContent></Card>
            <Card><CardContent class="py-3"><div class="text-xs text-muted-foreground">Rejected</div><div class="text-2xl font-semibold">{{ countRejected }}</div></CardContent></Card>
            <Card><CardContent class="py-3"><div class="text-xs text-muted-foreground">Total</div><div class="text-2xl font-semibold">{{ countTotal }}</div></CardContent></Card>
        </div>

        <div class="flex flex-wrap items-end justify-between gap-3">
            <div class="flex flex-wrap gap-2">
                <Button v-for="t in tabs" :key="t.key" as-child :variant="tab === t.key ? 'default' : 'outline'" size="sm">
                    <Link :href="tabHref(t.key)">{{ t.label }} ({{ t.count }})</Link>
                </Button>
            </div>
            <form class="flex gap-2" @submit.prevent="applySearch">
                <Input v-model="q" type="search" placeholder="Search name, code, email..." />
                <Button type="submit" variant="outline">Search</Button>
            </form>
        </div>

        <Card class="gap-0 overflow-hidden py-0">
            <Table class="w-full text-sm">
                <TableHeader>
                    <TableRow class="border-b text-left">
                        <TableHead class="p-2">Name</TableHead>
                        <TableHead class="p-2">User Code</TableHead>
                        <TableHead class="p-2">Email</TableHead>
                        <TableHead class="p-2">Department</TableHead>
                        <TableHead class="p-2">Role</TableHead>
                        <TableHead class="p-2">Status</TableHead>
                        <TableHead class="p-2">Actions</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow v-for="user in usersList" :key="user.id" class="border-b">
                        <TableCell class="p-2 align-top whitespace-normal font-medium">{{ user.nama_lengkap }}</TableCell>
                        <TableCell class="p-2 align-top whitespace-normal">{{ user.kode_singkatan }}</TableCell>
                        <TableCell class="p-2 align-top whitespace-normal">{{ user.email || '-' }}</TableCell>
                        <TableCell class="p-2 align-top whitespace-normal">{{ user.departemen_default }}<div v-if="user.allowed_departments" class="text-xs text-muted-foreground">{{ user.allowed_departments }}</div></TableCell>
                        <TableCell class="p-2 align-top whitespace-normal">{{ user.role }}</TableCell>
                        <TableCell class="p-2 align-top whitespace-normal"><Badge variant="outline">{{ user.status }}</Badge></TableCell>
                        <TableCell class="p-2 align-top whitespace-normal">
                            <div class="flex flex-wrap items-center gap-1">
                                <Button v-if="user.status === 'pending'" type="button" size="sm" @click="approve(user)">Approve</Button>
                                <Button v-if="user.status === 'pending'" type="button" variant="destructive" size="sm" @click="reject(user)">Reject</Button>
                                <NativeSelect v-model="roleForm[user.id]" :aria-label="`Role for ${user.kode_singkatan}`">
                                    <NativeSelectOption value="superadmin">superadmin</NativeSelectOption>
                                    <NativeSelectOption value="admin">admin</NativeSelectOption>
                                    <NativeSelectOption value="user">user</NativeSelectOption>
                                </NativeSelect>
                                <Button type="button" variant="outline" size="sm" @click="setRole(user)">Set Role</Button>
                                <Button type="button" variant="outline" size="sm" @click="openDeptModal(user)">Departments</Button>
                                <Button type="button" variant="destructive" size="sm" @click="remove(user)">Delete</Button>
                            </div>
                        </TableCell>
                    </TableRow>
                    <TableRow v-if="!usersList.length">
                        <TableCell colspan="7" class="p-6 text-center text-muted-foreground">No users found.</TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </Card>

        <Modal :open="showCreate" title="Create New Account" @close="showCreate = false">
            <form class="grid gap-3 md:grid-cols-2" @submit.prevent="createAccount">
                <div class="space-y-1">
                    <Label for="create_nama_lengkap">Full Name</Label>
                    <Input id="create_nama_lengkap" v-model="createForm.nama_lengkap" class="w-full" required />
                </div>
                <div class="space-y-1">
                    <Label for="create_kode_singkatan">User Code</Label>
                    <Input id="create_kode_singkatan" v-model="createForm.kode_singkatan" class="w-full" minlength="2" maxlength="10" required />
                </div>
                <div class="space-y-1">
                    <Label for="create_email">Email</Label>
                    <Input id="create_email" v-model="createForm.email" type="email" class="w-full" />
                </div>
                <div class="space-y-1">
                    <Label for="create_departemen">Department</Label>
                    <NativeSelect id="create_departemen" v-model="createForm.departemen" class="w-full">
                        <NativeSelectOption value="ALL">ALL</NativeSelectOption>
                        <NativeSelectOption v-for="d in allDepartments" :key="d.kode_dept" :value="d.kode_dept">{{ d.kode_dept }} - {{ d.nama_dept }}</NativeSelectOption>
                    </NativeSelect>
                </div>
                <div class="space-y-1">
                    <Label for="create_role">Role</Label>
                    <NativeSelect id="create_role" v-model="createForm.role" class="w-full">
                        <NativeSelectOption value="admin">admin</NativeSelectOption>
                        <NativeSelectOption value="superadmin">superadmin</NativeSelectOption>
                    </NativeSelect>
                </div>
                <div class="space-y-1">
                    <Label for="create_password">Password</Label>
                    <Input id="create_password" v-model="createForm.password" type="password" class="w-full" minlength="6" required />
                </div>
                <div class="space-y-1">
                    <Label for="create_password_confirm">Confirm Password</Label>
                    <Input id="create_password_confirm" v-model="createForm.password_confirm" type="password" class="w-full" minlength="6" required />
                </div>
                <div class="flex justify-end gap-2 md:col-span-2">
                    <Button type="button" variant="outline" @click="showCreate = false">Cancel</Button>
                    <Button type="submit">Create Account</Button>
                </div>
            </form>
        </Modal>

        <Modal :open="!!deptModalUser" :title="`Departments — ${deptModalUser?.kode_singkatan || ''}`" @close="deptModalUser = null">
            <form class="space-y-4" @submit.prevent="saveDepts">
                <div class="grid max-h-72 gap-2 overflow-y-auto sm:grid-cols-2">
                    <Label v-for="d in allDepartments" :key="d.kode_dept" class="flex items-center gap-2 text-sm">
                        <Checkbox
                            :model-value="deptSelection.includes(d.kode_dept)"
                            @update:model-value="(checked) => toggleDept(d.kode_dept, checked)"
                        />
                        {{ d.kode_dept }} - {{ d.nama_dept }}
                    </Label>
                </div>
                <div class="flex justify-end gap-2">
                    <Button type="button" variant="outline" @click="deptModalUser = null">Cancel</Button>
                    <Button type="submit">Save Departments</Button>
                </div>
            </form>
        </Modal>
    </div>
</template>
