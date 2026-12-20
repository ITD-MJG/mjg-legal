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

class RoleController extends Controller
{
    private const PROTECTED_ROLES = ['superadmin', 'admin', 'user'];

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

    private function rolePayload(Role $role): array
    {
        $role->loadMissing(['permissions:id,name', 'users:id,uuid,nama_lengkap,kode_singkatan,email,role']);

        return [
            'id' => $role->id,
            'name' => $role->name,
            'guard_name' => $role->guard_name,
            'is_protected' => in_array($role->name, self::PROTECTED_ROLES, true),
            'permissions' => $role->permissions->pluck('name')->sort()->values()->all(),
            'users_count' => $role->users->count(),
            'users' => $role->users->map(fn (User $user) => [
                'id' => $user->id,
                'uuid' => $user->uuid,
                'nama_lengkap' => $user->nama_lengkap,
                'kode_singkatan' => $user->kode_singkatan,
                'email' => $user->email,
                'role' => $user->role,
            ])->values()->all(),
        ];
    }

    public function index(Request $request): Response|RedirectResponse
    {
        $auth = $this->authorizeManage($request);
        if ($auth instanceof RedirectResponse) {
            return $auth;
        }

        $q = trim((string) $request->query('q', ''));
        $allRoles = Role::with('permissions:id,name')->withCount('users')->orderBy('name')->get();
        $roles = $allRoles
            ->when($q !== '', fn ($collection) => $collection->filter(
                fn (Role $role) => stripos($role->name, $q) !== false
                    || $role->permissions->contains(fn ($permission) => stripos($permission->name, $q) !== false)
            ))
            ->map(fn (Role $role) => [
                'id' => $role->id,
                'name' => $role->name,
                'guard_name' => $role->guard_name,
                'is_protected' => in_array($role->name, self::PROTECTED_ROLES, true),
                'permissions' => $role->permissions->pluck('name')->sort()->values()->all(),
                'users_count' => $role->users_count,
            ])
            ->values()
            ->all();

        return Inertia::render('Settings/Roles/Index', [
            'roles' => $roles,
            'permissions' => Permission::orderBy('name')->get(['id', 'name'])->map(fn ($permission) => [
                'id' => $permission->id,
                'name' => $permission->name,
            ])->all(),
            'summary' => [
                'total_roles' => $allRoles->count(),
                'protected_roles' => $allRoles->whereIn('name', self::PROTECTED_ROLES)->count(),
                'custom_roles' => $allRoles->whereNotIn('name', self::PROTECTED_ROLES)->count(),
                'total_permissions' => Permission::count(),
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

        return Inertia::render('Settings/Roles/Create', [
            'permissions' => Permission::orderBy('name')->get(['id', 'name'])->map(fn ($permission) => [
                'id' => $permission->id,
                'name' => $permission->name,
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
            'name' => ['required', 'string', 'max:100', Rule::unique('roles', 'name')],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ]);

        $role = Role::create([
            'name' => trim($data['name']),
            'guard_name' => 'web',
        ]);
        $role->syncPermissions(array_values(array_unique($data['permissions'] ?? [])));
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->flash('success', 'Role created successfully.');

        return redirect()->route('settings.roles.show', $role);
    }

    public function show(Request $request, Role $role): Response|RedirectResponse
    {
        $auth = $this->authorizeManage($request);
        if ($auth instanceof RedirectResponse) {
            return $auth;
        }

        return Inertia::render('Settings/Roles/Show', [
            'role' => $this->rolePayload($role),
            'availablePermissions' => Permission::orderBy('name')->pluck('name')->all(),
        ]);
    }

    public function edit(Request $request, Role $role): Response|RedirectResponse
    {
        $auth = $this->authorizeManage($request);
        if ($auth instanceof RedirectResponse) {
            return $auth;
        }

        return Inertia::render('Settings/Roles/Edit', [
            'role' => $this->rolePayload($role),
            'permissions' => Permission::orderBy('name')->get(['id', 'name'])->map(fn ($permission) => [
                'id' => $permission->id,
                'name' => $permission->name,
            ])->all(),
        ]);
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        $auth = $this->authorizeManage($request);
        if ($auth instanceof RedirectResponse) {
            return $auth;
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('roles', 'name')->ignore($role->id)],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ]);

        if (! in_array($role->name, self::PROTECTED_ROLES, true)) {
            $role->update(['name' => trim($data['name'])]);
        }

        if ($role->name === 'superadmin') {
            $role->syncPermissions(Permission::pluck('name')->all());
        } else {
            $role->syncPermissions(array_values(array_unique($data['permissions'] ?? [])));
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->flash('success', 'Role updated successfully.');

        return redirect()->route('settings.roles.show', $role);
    }

    public function destroy(Request $request, Role $role): RedirectResponse
    {
        $auth = $this->authorizeManage($request);
        if ($auth instanceof RedirectResponse) {
            return $auth;
        }

        if (in_array($role->name, self::PROTECTED_ROLES, true)) {
            $this->flash('error', 'Built-in roles cannot be deleted.');

            return redirect()->route('settings.roles.index');
        }

        if ($role->users()->count() > 0) {
            $this->flash('error', 'Cannot delete a role that is still assigned to users.');

            return redirect()->route('settings.roles.index');
        }

        $role->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->flash('success', 'Role deleted successfully.');

        return redirect()->route('settings.roles.index');
    }
}
