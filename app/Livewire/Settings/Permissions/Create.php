<?php

namespace App\Livewire\Settings\Permissions;

use App\Livewire\Concerns\InteractsWithSettingsAccess;
use App\Support\Audit;
use App\Support\Toast;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

#[Layout('components.layouts.app')]
#[Title('Tambah hak akses')]
class Create extends Component
{
    use InteractsWithSettingsAccess;

    public string $name = '';

    public array $roles = [];

    public function mount(): void
    {
        $this->authorizeSettingsManagement();
    }

    public function save(): void
    {
        if (! $this->authorizeSettingsManagement()) {
            return;
        }

        $data = $this->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('permissions', 'name')],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['string', 'exists:roles,name'],
        ]);

        $permission = Permission::create([
            'name' => trim($data['name']),
            'guard_name' => 'web',
        ]);
        $permission->syncRoles(array_values(array_unique($data['roles'] ?? [])));
        Audit::relation($permission, 'roles', [], $data['roles'] ?? []);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Toast::success('Hak akses berhasil ditambahkan.');

        $this->redirectRoute('settings.permissions.show', ['permission' => $permission->id]);
    }

    public function render()
    {
        return view('livewire.settings.permissions.create', [
            'roleOptions' => $this->settingsRoleOptions(),
        ]);
    }
}
