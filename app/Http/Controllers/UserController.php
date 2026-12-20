<?php

namespace App\Http\Controllers;

use App\Actions\Users\DeleteAccount;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class UserController extends Controller
{
    private const STATUSES = ['approved', 'pending', 'rejected'];

    private const BUILT_IN_ROLES = ['superadmin', 'admin', 'user'];

    private function authorizeManage(Request $request): User|RedirectResponse
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if (! $user->can('manage-user-approvals')) {
            $this->flash('error', 'Access denied. Settings can only be accessed by a Superadmin.');

            return redirect()->route('agreements.index');
        }

        return $user;
    }

    private function flash(string $type, string $message): void
    {
        session()->flash('medquest_flash', ['type' => $type, 'message' => $message]);
    }

    private function roleOptions(): array
    {
        return Role::orderBy('name')->get(['id', 'name'])->map(fn (Role $role) => [
            'id' => $role->id,
            'name' => $role->name,
        ])->all();
    }

    private function legacyRole(string $roleName): string
    {
        return in_array($roleName, self::BUILT_IN_ROLES, true) ? $roleName : 'user';
    }

    private function userPayload(User $user): array
    {
        $user->loadMissing('roles:id,name', 'roles.permissions:id,name');
        $permissions = $user->roles
            ->flatMap(fn (Role $role) => $role->permissions)
            ->unique('id')
            ->sortBy('name')
            ->values();

        return [
            'id' => $user->id,
            'uuid' => $user->uuid,
            'nama_lengkap' => $user->nama_lengkap,
            'kode_singkatan' => $user->kode_singkatan,
            'email' => $user->email,
            'departemen_default' => $user->departemen_default,
            'allowed_departments' => $user->allowed_departments,
            'role' => $user->role,
            'status' => $user->status,
            'roles' => $user->roles->map(fn (Role $role) => [
                'id' => $role->id,
                'name' => $role->name,
            ])->values()->all(),
            'permissions' => $permissions->map(fn ($permission) => [
                'id' => $permission->id,
                'name' => $permission->name,
            ])->values()->all(),
            'permissions_count' => $permissions->count(),
        ];
    }

    public function index(Request $request): Response|RedirectResponse
    {
        $auth = $this->authorizeManage($request);
        if ($auth instanceof RedirectResponse) {
            return $auth;
        }

        $q = trim((string) $request->query('q', ''));
        $roleFilter = trim((string) $request->query('role', ''));
        $statusFilter = strtolower(trim((string) $request->query('status', '')));
        if (! in_array($statusFilter, self::STATUSES, true)) {
            $statusFilter = '';
        }

        $query = User::with('roles:id,name', 'roles.permissions:id,name');

        if ($q !== '') {
            $like = '%'.$q.'%';
            $query->where(function ($builder) use ($like) {
                $builder->where('nama_lengkap', 'like', $like)
                    ->orWhere('kode_singkatan', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('departemen_default', 'like', $like)
                    ->orWhereHas('roles', fn ($roleQuery) => $roleQuery->where('name', 'like', $like));
            });
        }
        if ($roleFilter !== '') {
            $query->whereHas('roles', fn ($roleQuery) => $roleQuery->where('name', $roleFilter));
        }
        if ($statusFilter !== '') {
            $query->where('status', $statusFilter);
        }

        $users = $query->orderBy('nama_lengkap')->get()
            ->map(fn (User $user) => $this->userPayload($user))
            ->all();

        return Inertia::render('Settings/Users/Index', [
            'users' => $users,
            'roles' => $this->roleOptions(),
            'statuses' => self::STATUSES,
            'summary' => [
                'total_users' => User::count(),
                'approved_users' => User::where('status', 'approved')->count(),
                'pending_users' => User::where('status', 'pending')->count(),
                'rejected_users' => User::where('status', 'rejected')->count(),
                'total_roles' => Role::count(),
            ],
            'filters' => ['q' => $q, 'role' => $roleFilter, 'status' => $statusFilter],
        ]);
    }

    public function create(Request $request): Response|RedirectResponse
    {
        $auth = $this->authorizeManage($request);
        if ($auth instanceof RedirectResponse) {
            return $auth;
        }

        return Inertia::render('Settings/Users/Create', [
            'roles' => $this->roleOptions(),
            'statuses' => self::STATUSES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $auth = $this->authorizeManage($request);
        if ($auth instanceof RedirectResponse) {
            return $auth;
        }

        $email = strtolower(trim((string) $request->input('email', '')));
        $request->merge([
            'nama_lengkap' => trim((string) $request->input('nama_lengkap', '')),
            'kode_singkatan' => strtoupper(preg_replace('/[^A-Za-z0-9]/', '', trim((string) $request->input('kode_singkatan', '')))),
            'email' => $email !== '' ? $email : null,
            'departemen_default' => strtoupper(trim((string) $request->input('departemen_default', 'ALL'))) ?: 'ALL',
            'allowed_departments' => strtoupper(trim((string) $request->input('allowed_departments', ''))) ?: null,
        ]);

        $data = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'kode_singkatan' => ['required', 'string', 'min:2', 'max:10', Rule::unique('users', 'kode_singkatan')],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:6', 'same:password_confirm'],
            'password_confirm' => ['required', 'string'],
            'role' => ['required', 'string', Rule::exists('roles', 'name')->where('guard_name', 'web')],
            'departemen_default' => ['required', 'string', 'max:50'],
            'allowed_departments' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(self::STATUSES)],
        ]);

        $user = User::create([
            'nama_lengkap' => $data['nama_lengkap'],
            'kode_singkatan' => $data['kode_singkatan'],
            'email' => $data['email'] ?? null,
            'password' => $data['password'],
            'departemen_default' => $data['departemen_default'],
            'allowed_departments' => $data['allowed_departments'] ?? null,
            'role' => $this->legacyRole($data['role']),
            'status' => $data['status'],
        ]);
        $user->syncRoles([$data['role']]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->flash('success', 'User created successfully.');

        return redirect()->route('settings.users.show', $user);
    }

    public function show(Request $request, User $user): Response|RedirectResponse
    {
        $auth = $this->authorizeManage($request);
        if ($auth instanceof RedirectResponse) {
            return $auth;
        }

        return Inertia::render('Settings/Users/Show', [
            'user' => $this->userPayload($user),
        ]);
    }

    public function edit(Request $request, User $user): Response|RedirectResponse
    {
        $auth = $this->authorizeManage($request);
        if ($auth instanceof RedirectResponse) {
            return $auth;
        }

        return Inertia::render('Settings/Users/Edit', [
            'user' => $this->userPayload($user),
            'roles' => $this->roleOptions(),
            'statuses' => self::STATUSES,
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $auth = $this->authorizeManage($request);
        if ($auth instanceof RedirectResponse) {
            return $auth;
        }

        $email = strtolower(trim((string) $request->input('email', '')));
        $request->merge([
            'nama_lengkap' => trim((string) $request->input('nama_lengkap', '')),
            'email' => $email !== '' ? $email : null,
            'departemen_default' => strtoupper(trim((string) $request->input('departemen_default', 'ALL'))) ?: 'ALL',
            'allowed_departments' => strtoupper(trim((string) $request->input('allowed_departments', ''))) ?: null,
        ]);

        $data = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:6', 'same:password_confirm'],
            'password_confirm' => ['nullable', 'string'],
            'role' => ['required', 'string', Rule::exists('roles', 'name')->where('guard_name', 'web')],
            'departemen_default' => ['required', 'string', 'max:50'],
            'allowed_departments' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(self::STATUSES)],
        ]);

        $attributes = [
            'nama_lengkap' => $data['nama_lengkap'],
            'email' => $data['email'] ?? null,
            'departemen_default' => $data['departemen_default'],
            'allowed_departments' => $data['allowed_departments'] ?? null,
            'role' => $this->legacyRole($data['role']),
            'status' => $data['status'],
        ];
        if (! empty($data['password'])) {
            $attributes['password'] = $data['password'];
        }

        $user->update($attributes);
        $user->syncRoles([$data['role']]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->flash('success', 'User updated successfully.');

        return redirect()->route('settings.users.show', $user);
    }

    public function destroy(Request $request, User $user, DeleteAccount $action): RedirectResponse
    {
        $auth = $this->authorizeManage($request);
        if ($auth instanceof RedirectResponse) {
            return $auth;
        }

        try {
            $action->execute($user, $auth);
        } catch (ValidationException $e) {
            $message = collect($e->errors())->flatten()->first() ?: 'Unable to delete this user.';
            $this->flash('error', $message);

            return redirect()->route('settings.users.index');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->flash('success', 'User deleted successfully.');

        return redirect()->route('settings.users.index');
    }
}
