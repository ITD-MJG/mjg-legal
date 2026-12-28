<?php

namespace App\Livewire\Settings\Roles;

use App\Livewire\Concerns\InteractsWithSettingsAccess;
use App\Support\Audit;
use App\Support\Toast;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

#[Layout('components.layouts.app')]
#[Title('Ubah peran')]
class Edit extends Component
{
    use InteractsWithSettingsAccess;

    #[Locked]
    public Role $roleModel;

    public string $name = '';

    public array $permissions = [];

    public function mount(Role $role): void
    {
        $this->roleModel = $role;

        if (! $this->authorizeSettingsManagement()) {
            return;
        }

        $this->name = $role->name;
        $this->permissions = $role->permissions()->pluck('name')->sort()->values()->all();
    }

    public function save(): void
    {
        if (! $this->authorizeSettingsManagement()) {
            return;
        }

        $data = $this->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('roles', 'name')->ignore($this->roleModel->id)],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ]);

        if (! in_array($this->roleModel->name, self::PROTECTED_ROLES, true)) {
            $this->roleModel->update(['name' => trim($data['name'])]);
        }

        $oldPermissions = $this->roleModel->permissions()->pluck('name')->all();

        if ($this->roleModel->name === 'superadmin') {
            $this->roleModel->syncPermissions(Permission::pluck('name')->all());
        } else {
            $this->roleModel->syncPermissions(array_values(array_unique($data['permissions'] ?? [])));
        }

        Audit::relation($this->roleModel, 'permissions', $oldPermissions, $this->roleModel->permissions()->pluck('name')->all());
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Toast::success('Peran berhasil diperbarui.');

        $this->redirectRoute('settings.roles.show', ['role' => $this->roleModel->id]);
    }

    public function render()
    {
        return view('livewire.settings.roles.edit', [
            'role' => $this->rolePayload($this->roleModel),
            'permissionOptions' => $this->permissionOptions(),
        ]);
    }
}
