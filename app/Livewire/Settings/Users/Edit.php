<?php

namespace App\Livewire\Settings\Users;

use App\Livewire\Concerns\InteractsWithUserManagement;
use App\Models\User;
use App\Support\Toast;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Spatie\Permission\PermissionRegistrar;

#[Layout('components.layouts.app')]
#[Title('Edit User')]
class Edit extends Component
{
    use InteractsWithUserManagement;

    #[Locked]
    public User $user;

    public string $nama_lengkap = '';

    public ?string $email = '';

    public string $password = '';

    public string $password_confirm = '';

    public string $role = '';

    public string $departemen_default = 'ALL';

    public ?string $allowed_departments = '';

    public string $status = 'approved';

    public function mount(User $user): void
    {
        $this->user = $user;

        if (! $this->authorizeUserManagement()) {
            return;
        }

        $this->nama_lengkap = (string) ($user->nama_lengkap ?? '');
        $this->email = $user->email ?? '';
        $this->departemen_default = (string) ($user->departemen_default ?: 'ALL');
        $this->allowed_departments = $user->allowed_departments ?? '';
        $this->status = $user->status ?: 'approved';

        $roles = $this->roleOptions();
        $names = array_column($roles, 'name');
        $assigned = $user->roles()->orderBy('name')->value('name');

        if ($assigned) {
            $this->role = (string) $assigned;
        } elseif (in_array('user', $names, true)) {
            $this->role = 'user';
        } else {
            $this->role = (string) ($names[0] ?? '');
        }
    }

    public function save(): void
    {
        $actor = $this->authorizeUserManagement();
        if (! $actor) {
            return;
        }

        $this->nama_lengkap = trim($this->nama_lengkap);

        $email = strtolower(trim((string) $this->email));
        $this->email = $email !== '' ? $email : null;

        $this->departemen_default = strtoupper(trim($this->departemen_default)) ?: 'ALL';

        $allowed = strtoupper(trim((string) $this->allowed_departments));
        $this->allowed_departments = $allowed !== '' ? $allowed : null;

        $data = $this->validate([
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->user->id)],
            'password' => ['nullable', 'string', 'min:6', 'same:password_confirm'],
            'password_confirm' => ['nullable', 'string'],
            'role' => ['required', 'string', Rule::exists('roles', 'name')->where('guard_name', 'web')],
            'departemen_default' => ['required', 'string', 'max:50'],
            'allowed_departments' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(self::USER_STATUSES)],
        ]);

        $attributes = [
            'nama_lengkap' => $data['nama_lengkap'],
            'email' => $data['email'] ?? null,
            'departemen_default' => $data['departemen_default'],
            'allowed_departments' => $data['allowed_departments'] ?? null,
            'role' => $this->legacyRole($data['role']),
            'status' => $data['status'],
        ];
        if (! empty($data['password'])) {
            $attributes['password'] = $data['password'];
        }

        $this->user->update($attributes);
        $this->user->syncRoles([$data['role']]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Toast::success('User updated successfully.');

        $this->redirectRoute('settings.users.show', ['user' => $this->user->uuid]);
    }

    public function render()
    {
        return view('livewire.settings.users.edit', [
            'user' => $this->user,
            'roles' => $this->roleOptions(),
            'statuses' => self::USER_STATUSES,
        ]);
    }

    private function legacyRole(string $roleName): string
    {
        return in_array($roleName, ['superadmin', 'admin', 'user'], true) ? $roleName : 'user';
    }
}
