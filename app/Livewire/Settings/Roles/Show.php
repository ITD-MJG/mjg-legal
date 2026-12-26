<?php

namespace App\Livewire\Settings\Roles;

use App\Livewire\Concerns\InteractsWithSettingsAccess;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

#[Layout('components.layouts.app')]
#[Title('Peran')]
class Show extends Component
{
    use InteractsWithSettingsAccess;

    #[Locked]
    public Role $roleModel;

    public function mount(Role $role): void
    {
        $this->roleModel = $role;

        $this->authorizeSettingsManagement();
    }

    public function render()
    {
        return view('livewire.settings.roles.show', [
            'role' => $this->rolePayload($this->roleModel),
            'availablePermissions' => Permission::orderBy('name')->pluck('name')->all(),
        ]);
    }
}
