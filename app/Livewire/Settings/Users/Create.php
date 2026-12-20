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
#[Title('Create User')]
class Create extends Component
{
    use InteractsWithUserManagement;

    public string $nama_lengkap = '';

    public string $kode_singkatan = '';

    public ?string $email = '';

    public string $password = '';

    public string $password_confirm = '';

    public string $role = '';

    public string $departemen_default = 'ALL';

    public ?string $allowed_departments = '';

    public string $status = 'approved';

    public function mount(): void
    {
        if (! $this->authorizeUserManagement()) {
            return;
        }

        $roles = $this->roleOptions();
        $names = array_column($roles, 'name');
        $this->role = in_array('user', $names, true) ? 'user' : (string) ($names[0] ?? '');
    }

    public function save(): void
    {
        if (! $this->authorizeUserManagement()) {
            return;
        }

        $this->nama_lengkap = trim($this->nama_lengkap);
        $this->kode_singkatan = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', trim($this->kode_singkatan)));

        $email = strtolower(trim((string) $this->email));
        $this->email = $email !== '' ? $email : null;

        $this->departemen_default = strtoupper(trim($this->departemen_default)) ?: 'ALL';

        $allowed = strtoupper(trim((string) $this->allowed_departments));
        $this->allowed_departments = $allowed !== '' ? $allowed : null;

        $data = $this->validate([
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'kode_singkatan' => ['required', 'string', 'min:2', 'max:10', Rule::unique('users', 'kode_singkatan')],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:6', 'same:password_confirm'],
            'password_confirm' => ['required', 'string'],
            'role' => ['required', 'string', Rule::exists('roles', 'name')->where('guard_name', 'web')],
            'departemen_default' => ['required', 'string', 'max:50'],
            'allowed_departments' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(self::USER_STATUSES)],
        ]);

        $user = User::create([
            'nama_lengkap' => $data['nama_lengkap'],
            'kode_singkatan' => $data['kode_singkatan'],
            'email' => $data['email'] ?? null,
            'password' => $data['password'],
            'departemen_default' => $data['departemen_default'],
            'allowed_departments' => $data['allowed_departments'] ?? null,
            'role' => $this->legacyRole($data['role']),
            'status' => $data['status'],
        ]);
        $user->syncRoles([$data['role']]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Toast::success('User created successfully.');

        $this->redirectRoute('settings.users.show', ['user' => $user->uuid]);
    }

    public function render()
    {
        return view('livewire.settings.users.create', [
            'roles' => $this->roleOptions(),
            'statuses' => self::USER_STATUSES,
        ]);
    }

    private function legacyRole(string $roleName): string
    {
        return in_array($roleName, ['superadmin', 'admin', 'user'], true) ? $roleName : 'user';
    }
}
