<?php

namespace App\Livewire\Settings\Roles;

use App\Livewire\Concerns\InteractsWithSettingsAccess;
use App\Support\Audit;
use App\Support\Toast;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

#[Layout('components.layouts.app')]
#[Title('Tambah peran')]
class Create extends Component
{
    use InteractsWithSettingsAccess;

    public string $name = '';

    public array $permissions = [];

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
            'name' => ['required', 'string', 'max:100', Rule::unique('roles', 'name')],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ]);

        $role = Role::create([
            'name' => trim($data['name']),
            'guard_name' => 'web',
        ]);
        $role->syncPermissions(array_values(array_unique($data['permissions'] ?? [])));
        Audit::relation($role, 'permissions', [], $data['permissions'] ?? []);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Toast::success('Peran berhasil ditambahkan.');

        $this->redirectRoute('settings.roles.show', ['role' => $role->id]);
    }

    public function render()
    {
        return view('livewire.settings.roles.create', [
            'permissionOptions' => $this->permissionOptions(),
        ]);
    }
}
