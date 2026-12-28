<?php

namespace App\Livewire\Settings\Users;

use App\Livewire\Concerns\InteractsWithUserManagement;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Pengguna')]
class Show extends Component
{
    use InteractsWithUserManagement;

    #[Locked]
    public User $user;

    public function mount(User $user): void
    {
        $this->user = $user;

        $this->authorizeUserManagement('view-users');
    }

    public function render()
    {
        $user = $this->user->loadMissing('roles:id,name', 'roles.permissions:id,name');
        $permissions = $user->roles
            ->flatMap(fn ($role) => $role->permissions)
            ->unique('id')
            ->sortBy('name')
            ->values();

        return view('livewire.settings.users.show', [
            'user' => $user,
            'permissions' => $permissions,
        ]);
    }
}
