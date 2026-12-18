<script setup>
import { computed, reactive, ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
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
const approve = (user) => router.post(`/user-approvals/${user.id}/approve`, {}, { preserveScroll: true })
const reject = (user) => router.post(`/user-approvals/${user.id}/reject`, {}, { preserveScroll: true })
const remove = (user) => {
    if (!window.confirm(`Delete account ${user.kode_singkatan}?`)) return
    router.post(`/user-approvals/${user.id}/delete`, {}, { preserveScroll: true })
}
const roleForm = reactive({})
const setRole = (user) => router.post(`/user-approvals/${user.id}/role`, { new_role: roleForm[user.id] || user.role }, { preserveScroll: true })

const deptModalUser = ref(null)
const deptSelection = ref([])
const openDeptModal = (user) => {
    deptModalUser.value = user
    const raw = (user.allowed_departments || '').split(',').map((v) => v.trim().toUpperCase()).filter((v) => v && v !== 'ALL' && v !== 'NONE')
    deptSelection.value = raw.length ? raw : (user.departemen_default && user.departemen_default !== 'ALL' ? user.departemen_default.split(',').map((v) => v.trim().toUpperCase()) : [])
}
const saveDepts = () => {
    router.post(`/user-approvals/${deptModalUser.value.id}/departments`, { departments: deptSelection.value }, {
        preserveScroll: true,
        onSuccess: () => { deptModalUser.value = null },
    })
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
            <button type="button" class="btn" @click="showCreate = true">Create New Account</button>
        </div>

        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div class="card"><div class="card-content py-3"><div class="text-xs text-muted-foreground">Pending</div><div class="text-2xl font-semibold">{{ countPending }}</div></div></div>
            <div class="card"><div class="card-content py-3"><div class="text-xs text-muted-foreground">Approved</div><div class="text-2xl font-semibold">{{ countApproved }}</div></div></div>
            <div class="card"><div class="card-content py-3"><div class="text-xs text-muted-foreground">Rejected</div><div class="text-2xl font-semibold">{{ countRejected }}</div></div></div>
            <div class="card"><div class="card-content py-3"><div class="text-xs text-muted-foreground">Total</div><div class="text-2xl font-semibold">{{ countTotal }}</div></div></div>
        </div>

        <div class="flex flex-wrap items-end justify-between gap-3">
            <div class="flex flex-wrap gap-2">
                <Link v-for="t in tabs" :key="t.key" :href="tabHref(t.key)" class="btn" :data-variant="tab === t.key ? undefined : 'outline'" data-size="sm">{{ t.label }} ({{ t.count }})</Link>
            </div>
            <form class="flex gap-2" @submit.prevent="applySearch">
                <input v-model="q" type="search" class="input" placeholder="Search name, code, email..." />
                <button type="submit" class="btn" data-variant="outline">Search</button>
            </form>
        </div>

        <div class="card overflow-x-auto">
            <table class="table w-full text-sm">
                <thead><tr class="border-b text-left"><th class="p-2">Name</th><th class="p-2">User Code</th><th class="p-2">Email</th><th class="p-2">Department</th><th class="p-2">Role</th><th class="p-2">Status</th><th class="p-2">Actions</th></tr></thead>
                <tbody>
                    <tr v-for="user in usersList" :key="user.id" class="border-b align-top">
                        <td class="p-2 font-medium">{{ user.nama_lengkap }}</td>
                        <td class="p-2">{{ user.kode_singkatan }}</td>
                        <td class="p-2">{{ user.email || '-' }}</td>
                        <td class="p-2">{{ user.departemen_default }}<div v-if="user.allowed_departments" class="text-xs text-muted-foreground">{{ user.allowed_departments }}</div></td>
                        <td class="p-2">{{ user.role }}</td>
                        <td class="p-2"><span class="badge">{{ user.status }}</span></td>
                        <td class="p-2">
                            <div class="flex flex-wrap items-center gap-1">
                                <button v-if="user.status === 'pending'" type="button" class="btn" data-size="sm" @click="approve(user)">Approve</button>
                                <button v-if="user.status === 'pending'" type="button" class="btn" data-variant="destructive" data-size="sm" @click="reject(user)">Reject</button>
                                <select v-model="roleForm[user.id]" class="select" :aria-label="`Role for ${user.kode_singkatan}`">
                                    <option value="superadmin">superadmin</option>
                                    <option value="admin">admin</option>
                                    <option value="user">user</option>
                                </select>
                                <button type="button" class="btn" data-variant="outline" data-size="sm" @click="setRole(user)">Set Role</button>
                                <button type="button" class="btn" data-variant="outline" data-size="sm" @click="openDeptModal(user)">Departments</button>
                                <button type="button" class="btn" data-variant="destructive" data-size="sm" @click="remove(user)">Delete</button>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="!usersList.length"><td colspan="7" class="p-6 text-center text-muted-foreground">No users found.</td></tr>
                </tbody>
            </table>
        </div>

        <Modal :open="showCreate" title="Create New Account" @close="showCreate = false">
            <form class="grid gap-3 md:grid-cols-2" @submit.prevent="createAccount">
                <div class="space-y-1"><label class="label">Full Name</label><input v-model="createForm.nama_lengkap" class="input w-full" required /></div>
                <div class="space-y-1"><label class="label">User Code</label><input v-model="createForm.kode_singkatan" class="input w-full" minlength="2" maxlength="10" required /></div>
                <div class="space-y-1"><label class="label">Email</label><input v-model="createForm.email" type="email" class="input w-full" /></div>
                <div class="space-y-1">
                    <label class="label">Department</label>
                    <select v-model="createForm.departemen" class="select w-full">
                        <option value="ALL">ALL</option>
                        <option v-for="d in allDepartments" :key="d.kode_dept" :value="d.kode_dept">{{ d.kode_dept }} - {{ d.nama_dept }}</option>
                    </select>
                </div>
                <div class="space-y-1">
                    <label class="label">Role</label>
                    <select v-model="createForm.role" class="select w-full"><option value="admin">admin</option><option value="superadmin">superadmin</option></select>
                </div>
                <div class="space-y-1"><label class="label">Password</label><input v-model="createForm.password" type="password" class="input w-full" minlength="6" required /></div>
                <div class="space-y-1"><label class="label">Confirm Password</label><input v-model="createForm.password_confirm" type="password" class="input w-full" minlength="6" required /></div>
                <div class="flex justify-end gap-2 md:col-span-2"><button type="button" class="btn" data-variant="outline" @click="showCreate = false">Cancel</button><button type="submit" class="btn">Create Account</button></div>
            </form>
        </Modal>

        <Modal :open="!!deptModalUser" :title="`Departments — ${deptModalUser?.kode_singkatan || ''}`" @close="deptModalUser = null">
            <form class="space-y-4" @submit.prevent="saveDepts">
                <div class="grid max-h-72 gap-2 overflow-y-auto sm:grid-cols-2">
                    <label v-for="d in allDepartments" :key="d.kode_dept" class="flex items-center gap-2 text-sm">
                        <input v-model="deptSelection" type="checkbox" :value="d.kode_dept" /> {{ d.kode_dept }} - {{ d.nama_dept }}
                    </label>
                </div>
                <div class="flex justify-end gap-2"><button type="button" class="btn" data-variant="outline" @click="deptModalUser = null">Cancel</button><button type="submit" class="btn">Save Departments</button></div>
            </form>
        </Modal>
    </div>
</template>
