<?php

namespace App\Livewire\Settings\Users;

use App\Livewire\Concerns\InteractsWithUserManagement;
use App\Models\User;
use App\Support\Toast;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Spatie\Permission\PermissionRegistrar;

#[Layout('components.layouts.app')]
#[Title('Tambah pengguna')]
class Create extends Component
{
    use InteractsWithUserManagement;

    public string $nama_lengkap = '';

    public string $kode_singkatan = '';

    public ?string $email = '';

    public string $role = '';

    public string $departemen_default = 'ALL';

    public function mount(): void
    {
        if (! $this->authorizeUserManagement('create-users')) {
            return;
        }

        $roles = $this->roleOptions();
        $names = array_column($roles, 'name');
        $this->role = in_array('user', $names, true) ? 'user' : (string) ($names[0] ?? '');
    }

    public function save(): void
    {
        if (! $this->authorizeUserManagement('create-users')) {
            return;
        }

        $this->nama_lengkap = trim($this->nama_lengkap);
        $this->kode_singkatan = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', trim($this->kode_singkatan)));

        $email = strtolower(trim((string) $this->email));
        $this->email = $email !== '' ? $email : null;

        $this->departemen_default = strtoupper(trim($this->departemen_default)) ?: 'ALL';

        $data = $this->validate([
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'kode_singkatan' => ['required', 'string', 'min:2', 'max:10', Rule::unique('users', 'kode_singkatan')],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')],
            'role' => ['required', 'string', Rule::exists('roles', 'name')->where('guard_name', 'web')],
            'departemen_default' => ['required', 'string', 'max:50'],
        ]);

        $user = User::create([
            'nama_lengkap' => $data['nama_lengkap'],
            'kode_singkatan' => $data['kode_singkatan'],
            'email' => $data['email'] ?? null,
            'password' => User::DEFAULT_PASSWORD,
            'departemen_default' => $data['departemen_default'],
            'role' => $this->legacyRole($data['role']),
            'status' => 'approved',
        ]);
        $user->syncRoles([$data['role']]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Toast::success('Pengguna berhasil ditambahkan dengan kata sandi bawaan '.User::DEFAULT_PASSWORD);

        $this->redirectRoute('settings.users.show', ['user' => $user->uuid]);
    }

    public function render()
    {
        return view('livewire.settings.users.create', [
            'roles' => $this->roleOptions(),
        ]);
    }

    private function legacyRole(string $roleName): string
    {
        return in_array($roleName, ['superadmin', 'admin', 'user'], true) ? $roleName : 'user';
    }
}
