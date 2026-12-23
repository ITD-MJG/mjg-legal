<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <h1 class="text-2xl font-semibold">Account Approvals</h1>
            <p class="text-sm text-muted-foreground">Approve, reject, and manage user accounts.</p>
        </div>
        <button type="button" class="btn" wire:click="openCreate">Create New Account</button>
    </div>

    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <div class="card p-4">
            <div class="text-xs text-muted-foreground">Pending</div>
            <div class="text-2xl font-semibold tabular-nums">{{ $countPending }}</div>
        </div>
        <div class="card p-4">
            <div class="text-xs text-muted-foreground">Approved</div>
            <div class="text-2xl font-semibold tabular-nums">{{ $countApproved }}</div>
        </div>
        <div class="card p-4">
            <div class="text-xs text-muted-foreground">Rejected</div>
            <div class="text-2xl font-semibold tabular-nums">{{ $countRejected }}</div>
        </div>
        <div class="card p-4">
            <div class="text-xs text-muted-foreground">Total</div>
            <div class="text-2xl font-semibold tabular-nums">{{ $countTotal }}</div>
        </div>
    </div>

    <div class="flex flex-wrap items-end justify-between gap-3">
        <div class="flex flex-wrap gap-2">
            @php
                $tabs = [
                    ['key' => 'pending', 'label' => 'Pending', 'count' => $countPending],
                    ['key' => 'approved', 'label' => 'Approved', 'count' => $countApproved],
                    ['key' => 'rejected', 'label' => 'Rejected', 'count' => $countRejected],
                    ['key' => 'all', 'label' => 'All', 'count' => $countTotal],
                ];
            @endphp
            @foreach ($tabs as $item)
                @php
                    $params = array_filter(['tab' => $item['key'], 'q' => $search !== '' ? $search : null], fn ($value) => $value !== null && $value !== '');
                @endphp
                <a
                    href="{{ route('user.approvals', $params) }}"
                    class="btn"
                    data-size="sm"
                    @if ($tab === $item['key']) aria-current="page" @else data-variant="outline" @endif
                >
                    {{ $item['label'] }} ({{ $item['count'] }})
                </a>
            @endforeach
        </div>
        <form class="flex gap-2" role="search" wire:submit="applySearch">
            <input id="approval-search" type="search" name="q" wire:model="q" class="input" placeholder="Search name, code, email..." aria-label="Search users">
            <button type="submit" class="btn" data-variant="outline">Search</button>
        </form>
    </div>

    <section class="card gap-0 overflow-hidden py-0">
        <div class="overflow-x-auto rounded-b-xl px-0">
            <div class="table-container">
                <table class="table w-full min-w-[960px] text-sm">
                    <thead class="bg-muted/40 text-xs text-muted-foreground">
                        <tr class="border-b text-left hover:bg-transparent">
                            <th class="p-2 font-medium">Name</th>
                            <th class="p-2 font-medium">User Code</th>
                            <th class="p-2 font-medium">Email</th>
                            <th class="p-2 font-medium">Department</th>
                            <th class="p-2 font-medium">Role</th>
                            <th class="p-2 font-medium">Status</th>
                            <th class="p-2 font-medium">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($usersList as $user)
                            <tr wire:key="approval-user-{{ $user['id'] }}" class="border-b align-top last:border-0">
                                <td class="whitespace-normal p-2 align-top font-medium">{{ $user['nama_lengkap'] }}</td>
                                <td class="whitespace-normal p-2 align-top">{{ $user['kode_singkatan'] }}</td>
                                <td class="whitespace-normal p-2 align-top">{{ ($user['email'] ?? '') !== '' ? $user['email'] : '-' }}</td>
                                <td class="whitespace-normal p-2 align-top">
                                    {{ $user['departemen_default'] }}
                                    @if (! empty($user['allowed_departments']))
                                        <div class="text-xs text-muted-foreground">{{ $user['allowed_departments'] }}</div>
                                    @endif
                                </td>
                                <td class="whitespace-normal p-2 align-top">{{ $user['role'] }}</td>
                                <td class="whitespace-normal p-2 align-top">
                                    <span class="badge" data-variant="outline">{{ $user['status'] }}</span>
                                </td>
                                <td class="whitespace-normal p-2 align-top">
                                    <div class="flex flex-wrap items-center gap-1">
                                        @if ($user['status'] === 'pending')
                                            <button type="button" class="btn" data-size="sm" wire:click="approve('{{ $user['id'] }}')">Approve</button>
                                            <button type="button" class="btn" data-variant="destructive" data-size="sm" wire:click="reject('{{ $user['id'] }}')">Reject</button>
                                        @endif
                                        <select
                                            wire:model="roleForm.{{ $user['id'] }}"
                                            class="select"
                                            aria-label="Role for {{ $user['kode_singkatan'] }}"
                                        >
                                            <option value="superadmin" @selected(($roleForm[$user['id']] ?? $user['role'] ?? 'admin') === 'superadmin')>superadmin</option>
                                            <option value="admin" @selected(($roleForm[$user['id']] ?? $user['role'] ?? 'admin') === 'admin')>admin</option>
                                            <option value="user" @selected(($roleForm[$user['id']] ?? $user['role'] ?? 'admin') === 'user')>user</option>
                                        </select>
                                        <button type="button" class="btn" data-variant="outline" data-size="sm" wire:click="setRole('{{ $user['id'] }}')">Set Role</button>
                                        <button type="button" class="btn" data-variant="outline" data-size="sm" wire:click="openDepartments('{{ $user['id'] }}')">Departments</button>
                                        <button
                                            type="button"
                                            class="btn"
                                            data-variant="destructive"
                                            data-size="sm"
                                            x-on:click="$dispatch('confirm-delete', { message: @js('Delete account '.$user['kode_singkatan'].'? This cannot be undone.'), action: () => $wire.delete('{{ $user['id'] }}') })"
                                        >Delete</button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="p-6 text-center text-muted-foreground">No users found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <dialog
        id="create-account-modal"
        class="dialog"
        aria-labelledby="create-account-title"
        @if ($showCreate) open @endif
    >
        <form class="sm:max-w-2xl" wire:submit="createAccount">
            <header>
                <h2 id="create-account-title">Create New Account</h2>
            </header>
            <section class="grid gap-3 md:grid-cols-2">
                <div class="space-y-1" role="group">
                    <label for="create_nama_lengkap" class="text-xs">Full Name</label>
                    <input id="create_nama_lengkap" type="text" wire:model="nama_lengkap" class="input w-full" required>
                </div>
                <div class="space-y-1" role="group">
                    <label for="create_kode_singkatan" class="text-xs">User Code</label>
                    <input id="create_kode_singkatan" type="text" wire:model="kode_singkatan" class="input w-full" minlength="2" maxlength="10" required>
                </div>
                <div class="space-y-1" role="group">
                    <label for="create_email" class="text-xs">Email</label>
                    <input id="create_email" type="email" wire:model="email" class="input w-full">
                </div>
                <div class="space-y-1" role="group">
                    <label for="create_departemen" class="text-xs">Department</label>
                    <select id="create_departemen" wire:model="departemen" class="select w-full">
                        <option value="ALL" @selected($departemen === 'ALL')>ALL</option>
                        @foreach ($allDepartments as $department)
                            <option value="{{ $department['kode_dept'] }}" @selected($departemen === $department['kode_dept'])>{{ $department['kode_dept'] }} - {{ $department['nama_dept'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="space-y-1" role="group">
                    <label for="create_role" class="text-xs">Role</label>
                    <select id="create_role" wire:model="role" class="select w-full">
                        <option value="admin" @selected($role === 'admin')>admin</option>
                        <option value="superadmin" @selected($role === 'superadmin')>superadmin</option>
                    </select>
                </div>
                <div class="space-y-1" role="group">
                    <label for="create_password" class="text-xs">Password</label>
                    <input id="create_password" type="password" wire:model="password" class="input w-full" minlength="6" required>
                </div>
                <div class="space-y-1" role="group">
                    <label for="create_password_confirm" class="text-xs">Confirm Password</label>
                    <input id="create_password_confirm" type="password" wire:model="password_confirm" class="input w-full" minlength="6" required>
                </div>
            </section>
            <footer>
                <button type="button" class="btn" data-variant="outline" wire:click="closeCreate">Cancel</button>
                <button type="submit" class="btn">Create Account</button>
            </footer>
        </form>
    </dialog>

    <dialog
        id="departments-modal"
        class="dialog"
        aria-labelledby="departments-modal-title"
        @if ($deptModalUser) open @endif
    >
        <form class="sm:max-w-lg" wire:submit="updateDepartments">
            <header>
                <h2 id="departments-modal-title">Departments — {{ $deptModalUser['kode_singkatan'] ?? '' }}</h2>
            </header>
            <section class="grid max-h-72 gap-2 overflow-y-auto sm:grid-cols-2">
                @foreach ($allDepartments as $department)
                    <label for="dept-{{ $department['kode_dept'] }}" class="flex items-center gap-2 text-sm">
                        <input
                            id="dept-{{ $department['kode_dept'] }}"
                            type="checkbox"
                            class="checkbox"
                            wire:model="deptSelection"
                            value="{{ $department['kode_dept'] }}"
                        >
                        {{ $department['kode_dept'] }} - {{ $department['nama_dept'] }}
                    </label>
                @endforeach
            </section>
            <footer>
                <button type="button" class="btn" data-variant="outline" wire:click="closeDepartments">Cancel</button>
                <button type="submit" class="btn">Save Departments</button>
            </footer>
        </form>
    </dialog>
</div>
