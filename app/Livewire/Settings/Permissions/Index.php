<?php

namespace App\Livewire\Settings\Permissions;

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
#[Title('Permissions')]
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

    public function delete(int $permissionId): void
    {
        if (! $this->authorizeSettingsManagement()) {
            return;
        }

        $permission = Permission::find($permissionId);
        if (! $permission) {
            $this->redirectRoute('settings.permissions.index');

            return;
        }

        if ($permission->roles()->count() > 0) {
            Toast::error('Cannot delete a permission that is still assigned to a role.');
            $this->redirectRoute('settings.permissions.index');

            return;
        }

        $permission->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Toast::success('Permission deleted successfully.');
        $this->redirectRoute('settings.permissions.index');
    }

    public function render()
    {
        $user = Auth::user();
        if (! $user instanceof User || ! $user->can('manage-user-approvals')) {
            return view('livewire.settings.permissions.index', [
                'permissions' => [],
                'roles' => [],
                'summary' => [
                    'total_permissions' => 0,
                    'assigned_permissions' => 0,
                    'unassigned_permissions' => 0,
                    'total_roles' => 0,
                ],
                'filters' => ['q' => ''],
            ]);
        }

        $q = trim($this->q);
        $allPermissions = Permission::with('roles:id,name')->orderBy('name')->get();
        $permissions = $allPermissions
            ->when($q !== '', fn ($collection) => $collection->filter(
                fn (Permission $permission) => stripos($permission->name, $q) !== false
                    || $permission->roles->contains(fn (Role $role) => stripos($role->name, $q) !== false)
            ))
            ->map(fn (Permission $permission) => $this->permissionPayload($permission))
            ->values()
            ->all();

        return view('livewire.settings.permissions.index', [
            'permissions' => $permissions,
            'roles' => $this->settingsRoleOptions(),
            'summary' => [
                'total_permissions' => $allPermissions->count(),
                'assigned_permissions' => $allPermissions->filter(fn (Permission $permission) => $permission->roles->isNotEmpty())->count(),
                'unassigned_permissions' => $allPermissions->filter(fn (Permission $permission) => $permission->roles->isEmpty())->count(),
                'total_roles' => Role::count(),
            ],
            'filters' => ['q' => $q],
        ]);
    }
}
