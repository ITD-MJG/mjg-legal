<?php

namespace App\Livewire\Settings\Permissions;

use App\Livewire\Concerns\InteractsWithSettingsAccess;
use App\Models\User;
use App\Support\Toast;
use Illuminate\Support\Facades\Auth;
use App\Livewire\Concerns\PaginatesRows;
use App\Livewire\Concerns\SortsRows;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

#[Layout('components.layouts.app')]
#[Title('Hak Akses')]
class Index extends Component
{
    use InteractsWithSettingsAccess;
    use PaginatesRows;
    use SortsRows;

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
            Toast::error('Hak akses yang masih dipakai peran tidak dapat dihapus.');
            $this->redirectRoute('settings.permissions.index');

            return;
        }

        $permission->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Toast::success('Hak akses berhasil dihapus.');
        $this->redirectRoute('settings.permissions.index');
    }

    public function render()
    {
        $user = Auth::user();
        if (! $user instanceof User || ! $user->can('manage-user-approvals')) {
            return view('livewire.settings.permissions.index', [
                'permissions' => [],
                'paginator' => $this->paginateRows([]),
                'roles' => [],
                'filters' => ['q' => ''],
            ]);
        }

        $q = trim($this->q);
        $allPermissions = Permission::with('roles:id,name')->orderBy('name')->get();
        $permissions = $allPermissions
            ->when($q !== '', fn ($collection) => $collection->filter(
                fn (Permission $permission) => stripos($permission->name, $q) !== false
                    || $permission->roles->contains(fn (Role $role) => $role->name !== 'superadmin' && stripos($role->name, $q) !== false)
            ))
            ->map(function (Permission $permission) {
                $payload = $this->permissionPayload($permission);
                // Superadmin bypasses every gate, so it is not listed; roles_count still counts it for the delete guard.
                $payload['roles'] = array_values(array_filter($payload['roles'], fn (array $role) => $role['name'] !== 'superadmin'));

                return $payload;
            })
            ->values()
            ->all();

        $paginator = $this->paginateRows($this->sortRows($permissions));

        return view('livewire.settings.permissions.index', [
            'permissions' => $paginator->items(),
            'paginator' => $paginator,
            'roles' => $this->settingsRoleOptions(),
            'filters' => ['q' => $q],
        ]);
    }

    protected function sortableColumns(): array
    {
        return [
            'name' => fn (array $permission) => $permission['name'],
            'roles' => fn (array $permission) => collect($permission['roles'])->pluck('name')->implode(', '),
        ];
    }
}
