<?php

namespace App\Livewire\Settings\Permissions;

use App\Livewire\Concerns\InteractsWithSettingsAccess;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Spatie\Permission\Models\Permission;

#[Layout('components.layouts.app')]
#[Title('Permission')]
class Show extends Component
{
    use InteractsWithSettingsAccess;

    #[Locked]
    public Permission $permissionModel;

    public function mount(Permission $permission): void
    {
        $this->permissionModel = $permission;

        $this->authorizeSettingsManagement();
    }

    public function render()
    {
        $payload = $this->permissionPayload($this->permissionModel);
        $payload['users'] = User::permission($this->permissionModel->name)
            ->orderBy('nama_lengkap')
            ->get(['id', 'uuid', 'nama_lengkap', 'kode_singkatan', 'email', 'role'])
            ->map(fn (User $user) => [
                'id' => $user->id,
                'uuid' => $user->uuid,
                'nama_lengkap' => $user->nama_lengkap,
                'kode_singkatan' => $user->kode_singkatan,
                'email' => $user->email,
                'role' => $user->role,
            ])
            ->values()
            ->all();

        return view('livewire.settings.permissions.show', [
            'permission' => $payload,
        ]);
    }
}
