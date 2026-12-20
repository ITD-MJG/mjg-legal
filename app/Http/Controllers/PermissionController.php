<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PermissionController extends Controller
{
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

    private function permissionPayload(Permission $permission): array
    {
        $permission->loadMissing('roles:id,name');

        return [
            'id' => $permission->id,
            'name' => $permission->name,
            'guard_name' => $permission->guard_name,
            'roles' => $permission->roles->map(fn (Role $role) => [
                'id' => $role->id,
                'name' => $role->name,
            ])->values()->all(),
            'roles_count' => $permission->roles->count(),
        ];
    }

    public function index(Request $request): Response|RedirectResponse
    {
        $auth = $this->authorizeManage($request);
        if ($auth instanceof RedirectResponse) {
            return $auth;
        }

        $q = trim((string) $request->query('q', ''));
        $allPermissions = Permission::with('roles:id,name')->orderBy('name')->get();
        $permissions = $allPermissions
            ->when($q !== '', fn ($collection) => $collection->filter(
                fn (Permission $permission) => stripos($permission->name, $q) !== false
                    || $permission->roles->contains(fn (Role $role) => stripos($role->name, $q) !== false)
            ))
            ->map(fn (Permission $permission) => $this->permissionPayload($permission))
            ->values()
            ->all();

        return Inertia::render('Settings/Permissions/Index', [
            'permissions' => $permissions,
            'roles' => Role::orderBy('name')->get(['id', 'name'])->map(fn (Role $role) => [
                'id' => $role->id,
                'name' => $role->name,
            ])->all(),
            'summary' => [
                'total_permissions' => $allPermissions->count(),
                'assigned_permissions' => $allPermissions->filter(fn (Permission $permission) => $permission->roles->isNotEmpty())->count(),
                'unassigned_permissions' => $allPermissions->filter(fn (Permission $permission) => $permission->roles->isEmpty())->count(),
                'total_roles' => Role::count(),
            ],
            'filters' => ['q' => $q],
        ]);
    }

    public function create(Request $request): Response|RedirectResponse
    {
        $auth = $this->authorizeManage($request);
        if ($auth instanceof RedirectResponse) {
            return $auth;
        }

        return Inertia::render('Settings/Permissions/Create', [
            'roles' => Role::orderBy('name')->get(['id', 'name'])->map(fn (Role $role) => [
                'id' => $role->id,
                'name' => $role->name,
            ])->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $auth = $this->authorizeManage($request);
        if ($auth instanceof RedirectResponse) {
            return $auth;
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('permissions', 'name')],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['string', 'exists:roles,name'],
        ]);

        $permission = Permission::create([
            'name' => trim($data['name']),
            'guard_name' => 'web',
        ]);
        $permission->syncRoles(array_values(array_unique($data['roles'] ?? [])));
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->flash('success', 'Permission created successfully.');

        return redirect()->route('settings.permissions.show', $permission);
    }

    public function show(Request $request, Permission $permission): Response|RedirectResponse
    {
        $auth = $this->authorizeManage($request);
        if ($auth instanceof RedirectResponse) {
            return $auth;
        }

        $payload = $this->permissionPayload($permission);
        $payload['users'] = User::permission($permission->name)
            ->orderBy('nama_lengkap')
            ->get(['id', 'uuid', 'nama_lengkap', 'kode_singkatan', 'email', 'role'])
            ->map(fn (User $user) => [
                'id' => $user->id,
                'uuid' => $user->uuid,
                'nama_lengkap' => $user->nama_lengkap,
                'kode_singkatan' => $user->kode_singkatan,
                'email' => $user->email,
                'role' => $user->role,
            ])->values()->all();

        return Inertia::render('Settings/Permissions/Show', [
            'permission' => $payload,
        ]);
    }

    public function edit(Request $request, Permission $permission): Response|RedirectResponse
    {
        $auth = $this->authorizeManage($request);
        if ($auth instanceof RedirectResponse) {
            return $auth;
        }

        return Inertia::render('Settings/Permissions/Edit', [
            'permission' => $this->permissionPayload($permission),
            'roles' => Role::orderBy('name')->get(['id', 'name'])->map(fn (Role $role) => [
                'id' => $role->id,
                'name' => $role->name,
            ])->all(),
        ]);
    }

    public function update(Request $request, Permission $permission): RedirectResponse
    {
        $auth = $this->authorizeManage($request);
        if ($auth instanceof RedirectResponse) {
            return $auth;
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('permissions', 'name')->ignore($permission->id)],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['string', 'exists:roles,name'],
        ]);

        $permission->update(['name' => trim($data['name'])]);
        $permission->syncRoles(array_values(array_unique($data['roles'] ?? [])));
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->flash('success', 'Permission updated successfully.');

        return redirect()->route('settings.permissions.show', $permission);
    }

    public function destroy(Request $request, Permission $permission): RedirectResponse
    {
        $auth = $this->authorizeManage($request);
        if ($auth instanceof RedirectResponse) {
            return $auth;
        }

        if ($permission->roles()->count() > 0) {
            $this->flash('error', 'Cannot delete a permission that is still assigned to a role.');

            return redirect()->route('settings.permissions.index');
        }

        $permission->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->flash('success', 'Permission deleted successfully.');

        return redirect()->route('settings.permissions.index');
    }
}
