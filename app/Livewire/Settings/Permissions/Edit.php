<?php

namespace App\Livewire\Settings\Permissions;

use App\Livewire\Concerns\InteractsWithSettingsAccess;
use App\Support\Audit;
use App\Support\Toast;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

#[Layout('components.layouts.app')]
#[Title('Ubah hak akses')]
class Edit extends Component
{
    use InteractsWithSettingsAccess;

    #[Locked]
    public Permission $permissionModel;

    public string $name = '';

    public array $roles = [];

    public function mount(Permission $permission): void
    {
        $this->permissionModel = $permission;

        if (! $this->authorizeSettingsManagement()) {
            return;
        }

        $this->name = $permission->name;
        $this->roles = $permission->roles()->orderBy('name')->pluck('name')->all();
    }

    public function save(): void
    {
        if (! $this->authorizeSettingsManagement()) {
            return;
        }

        $data = $this->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('permissions', 'name')->ignore($this->permissionModel->id)],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['string', 'exists:roles,name'],
        ]);

        $this->permissionModel->update(['name' => trim($data['name'])]);
        $oldRoles = $this->permissionModel->roles()->pluck('name')->all();
        $this->permissionModel->syncRoles(array_values(array_unique($data['roles'] ?? [])));
        Audit::relation($this->permissionModel, 'roles', $oldRoles, $data['roles'] ?? []);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Toast::success('Hak akses berhasil diperbarui.');

        $this->redirectRoute('settings.permissions.show', ['permission' => $this->permissionModel->id]);
    }

    public function render()
    {
        return view('livewire.settings.permissions.edit', [
            'permission' => $this->permissionPayload($this->permissionModel),
            'roleOptions' => $this->settingsRoleOptions(),
        ]);
    }
}
