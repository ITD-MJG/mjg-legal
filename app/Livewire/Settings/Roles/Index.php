<?php

namespace App\Livewire\Settings\Roles;

use App\Livewire\Concerns\InteractsWithSettingsAccess;
use App\Models\User;
use App\Support\Toast;
use Illuminate\Support\Facades\Auth;
use App\Livewire\Concerns\PaginatesRows;
use App\Livewire\Concerns\SelectsRows;
use App\Livewire\Concerns\SortsRows;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

#[Layout('components.layouts.app')]
#[Title('Peran')]
class Index extends Component
{
    use InteractsWithSettingsAccess;
    use PaginatesRows;
    use SelectsRows;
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
            Toast::error('Peran bawaan tidak dapat dihapus.');
            $this->redirectRoute('settings.roles.index');

            return;
        }

        if ($role->users()->count() > 0) {
            Toast::error('Peran yang masih dipakai pengguna tidak dapat dihapus.');
            $this->redirectRoute('settings.roles.index');

            return;
        }

        $role->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Toast::success('Peran berhasil dihapus.');
        $this->redirectRoute('settings.roles.index');
    }

    public function bulkDelete(): void
    {
        if (! $this->authorizeSettingsManagement()) {
            return;
        }

        $roles = Role::whereIn('id', $this->selected)
            ->whereNotIn('name', self::PROTECTED_ROLES)
            ->whereDoesntHave('users')
            ->get();
        $roles->each->delete();
        $this->selected = [];

        if ($roles->isEmpty()) {
            Toast::error('Tidak ada peran yang dapat dihapus.');

            return;
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Toast::success("{$roles->count()} peran berhasil dihapus.");
    }

    public function render()
    {
        $user = Auth::user();
        if (! $user instanceof User || ! $user->can('manage-user-approvals')) {
            return view('livewire.settings.roles.index', [
                'roles' => [],
                'selectableIds' => [],
                'paginator' => $this->paginateRows([]),
                'permissions' => [],
                'filters' => ['q' => ''],
            ]);
        }

        $q = trim($this->q);
        // Superadmin bypasses every gate (Gate::before), so there is nothing to manage here.
        $allRoles = Role::with('permissions:id,name')->withCount('users')
            ->where('name', '!=', 'superadmin')->orderBy('name')->get();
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
                'permissions_count' => $role->permissions->count(),
                'users_count' => $role->users_count,
            ])
            ->values()
            ->all();

        $paginator = $this->paginateRows($this->sortRows($roles));

        $selectableIds = collect($paginator->items())
            ->where('is_protected', false)->where('users_count', 0)->pluck('id')->all();
        $this->pruneSelection($selectableIds);

        return view('livewire.settings.roles.index', [
            'selectableIds' => $selectableIds,
            'roles' => $paginator->items(),
            'paginator' => $paginator,
            'permissions' => $this->permissionOptions(),
            'filters' => ['q' => $q],
        ]);
    }

    protected function sortableColumns(): array
    {
        return [
            'name' => fn (array $role) => $role['name'],
            'permissions_count' => fn (array $role) => $role['permissions_count'],
            'users_count' => fn (array $role) => $role['users_count'],
        ];
    }
}
