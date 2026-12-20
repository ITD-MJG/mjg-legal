<?php

namespace App\Livewire\Settings\Roles;

use App\Livewire\Concerns\InteractsWithSettingsAccess;
use App\Models\User;
use App\Support\Toast;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

#[Layout('components.layouts.app')]
#[Title('Roles')]
class Index extends Component
{
    use InteractsWithSettingsAccess;

    #[Url(as: 'q', except: '')]
    public string $q = '';

    public function mount(): void
    {
        $this->authorizeSettingsManagement();
        $this->q = trim($this->q);
    }

    public function applyFilters(): void
    {
        $this->q = trim($this->q);
    }

    public function resetFilters(): void
    {
        $this->q = '';
    }

    public function delete(int $roleId): void
    {
        if (! $this->authorizeSettingsManagement()) {
            return;
        }

        $role = Role::find($roleId);
        if (! $role) {
            $this->redirectRoute('settings.roles.index');

            return;
        }

        if (in_array($role->name, self::PROTECTED_ROLES, true)) {
            Toast::error('Built-in roles cannot be deleted.');
            $this->redirectRoute('settings.roles.index');

            return;
        }

        if ($role->users()->count() > 0) {
            Toast::error('Cannot delete a role that is still assigned to users.');
            $this->redirectRoute('settings.roles.index');

            return;
        }

        $role->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Toast::success('Role deleted successfully.');
        $this->redirectRoute('settings.roles.index');
    }

    public function render()
    {
        $user = Auth::user();
        if (! $user instanceof User || ! $user->can('manage-user-approvals')) {
            return view('livewire.settings.roles.index', [
                'roles' => [],
                'permissions' => [],
                'summary' => [
                    'total_roles' => 0,
                    'protected_roles' => 0,
                    'custom_roles' => 0,
                    'total_permissions' => 0,
                ],
                'filters' => ['q' => ''],
            ]);
        }

        $q = trim($this->q);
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

        return view('livewire.settings.roles.index', [
            'roles' => $roles,
            'permissions' => $this->permissionOptions(),
            'summary' => [
                'total_roles' => $allRoles->count(),
                'protected_roles' => $allRoles->whereIn('name', self::PROTECTED_ROLES)->count(),
                'custom_roles' => $allRoles->whereNotIn('name', self::PROTECTED_ROLES)->count(),
                'total_permissions' => Permission::count(),
            ],
            'filters' => ['q' => $q],
        ]);
    }
}
