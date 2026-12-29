<?php

namespace App\Livewire\Settings\Users;

use App\Enums\AccountStatus;
use App\Actions\Users\DeleteAccount;
use App\Livewire\Concerns\InteractsWithUserManagement;
use App\Models\User;
use App\Support\Audit;
use App\Support\Toast;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use App\Livewire\Concerns\PaginatesRows;
use App\Livewire\Concerns\SelectsRows;
use App\Livewire\Concerns\SortsRows;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

#[Layout('components.layouts.app')]
#[Title('Pengguna')]
class Index extends Component
{
    use InteractsWithUserManagement;
    use PaginatesRows;
    use SelectsRows;
    use SortsRows;

    #[Url(as: 'q', except: '')]
    public string $q = '';

    #[Url(as: 'role', except: '')]
    public string $role = '';

    #[Url(as: 'status', except: '')]
    public string $status = '';

    public string $bulkRole = '';

    public function mount(): void
    {
        $this->authorizeUserManagement('view-any-users');
        $this->normalizeFilters();
    }

    public function applyFilters(): void
    {
        $this->normalizeFilters();
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->q = '';
        $this->role = '';
        $this->status = '';
        $this->resetPage();
    }

    public function setStatus(string $uuid, string $status): void
    {
        $actor = $this->authorizeUserManagement('edit-users');
        $target = $actor ? (new User)->resolveRouteBinding($uuid) : null;
        // Changing your own status could lock you out.
        if (! $target || $target->is($actor) || ! in_array($status, self::USER_STATUSES, true)) {
            return;
        }

        $target->forceFill(['status' => $status]);
        // Drop the "Remember Me" cookie of anyone losing access.
        if ($status !== 'approved') {
            $target->remember_token = Str::random(60);
        }
        $target->save();
        Toast::success('Status pengguna diubah menjadi '.mb_strtolower(AccountStatus::from($status)->label()).'.');
    }

    public function resetPassword(string $uuid): void
    {
        $actor = $this->authorizeUserManagement('edit-users');
        $target = $actor ? (new User)->resolveRouteBinding($uuid) : null;
        // Own password is changed via "Change My Password".
        if (! $target || $target->is($actor)) {
            return;
        }

        $target->forceFill([
            'password' => User::DEFAULT_PASSWORD,
            'remember_token' => Str::random(60),
        ])->save();
        Toast::success('Kata sandi diatur ulang menjadi '.User::DEFAULT_PASSWORD);
    }

    public function delete(string $uuid): void
    {
        $actor = $this->authorizeUserManagement('delete-users');
        if (! $actor) {
            return;
        }

        $target = (new User)->resolveRouteBinding($uuid);
        if (! $target) {
            $this->redirectRoute('settings.users.index');

            return;
        }

        try {
            app(DeleteAccount::class)->execute($target, $actor);
        } catch (ValidationException $e) {
            $message = collect($e->errors())->flatten()->first() ?: 'Pengguna ini tidak dapat dihapus.';
            Toast::error((string) $message);
            $this->redirectRoute('settings.users.index');

            return;
        } catch (AuthorizationException) {
            Toast::error('Akses ditolak. Anda tidak memiliki izin mengelola pengguna.');
            $this->redirectRoute('documents.index');

            return;
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Toast::success('Pengguna berhasil dihapus.');
        $this->redirectRoute('settings.users.index');
    }

    public function bulkAssignRole(): void
    {
        $actor = $this->authorizeUserManagement('edit-users');
        if (! $actor) {
            return;
        }

        $roleName = trim($this->bulkRole);
        if ($roleName === '' || $roleName === 'superadmin' || ! Role::where('name', $roleName)->where('guard_name', 'web')->exists()) {
            Toast::error('Pilih peran yang valid.');

            return;
        }

        $targets = User::whereIn('uuid', $this->selected)
            ->whereKeyNot($actor->id)
            ->whereDoesntHave('roles', fn ($roleQuery) => $roleQuery->where('name', 'superadmin'))
            ->get();

        if ($targets->isEmpty()) {
            Toast::error('Tidak ada pengguna yang dapat diubah.');

            return;
        }

        foreach ($targets as $target) {
            $oldRoles = $target->roles()->pluck('name')->all();
            $target->forceFill(['role' => $this->legacyRole($roleName)])->save();
            $target->syncRoles([$roleName]);
            Audit::relation($target, 'roles', $oldRoles, [$roleName]);
        }

        $this->selected = [];
        $this->bulkRole = '';
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Toast::success("{$targets->count()} pengguna berhasil diubah perannya menjadi {$roleName}.");
    }

    public function bulkDelete(): void
    {
        $actor = $this->authorizeUserManagement('delete-users');
        if (! $actor) {
            return;
        }

        $targets = User::whereIn('uuid', $this->selected)->whereKeyNot($actor->id)->get();
        $targets->each(fn (User $target) => app(DeleteAccount::class)->execute($target, $actor));
        $this->selected = [];

        if ($targets->isEmpty()) {
            Toast::error('Tidak ada pengguna yang dapat dihapus.');

            return;
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Toast::success("{$targets->count()} pengguna berhasil dihapus.");
    }

    public function render()
    {
        $user = $this->currentManagementUser();
        if (! $user || ! $user->can('view-any-users')) {
            return view('livewire.settings.users.index', [
                'users' => [],
                'selectableIds' => [],
                'paginator' => $this->paginateRows([]),
                'roles' => [],
                'statuses' => self::USER_STATUSES,
                'filters' => ['q' => '', 'role' => '', 'status' => ''],
            ]);
        }

        $q = trim($this->q);
        $roleFilter = trim($this->role);
        $statusFilter = strtolower(trim($this->status));
        if (! in_array($statusFilter, self::USER_STATUSES, true)) {
            $statusFilter = '';
        }

        // Superadmin accounts are not managed from this list, and the role is not offered as a filter.
        if ($roleFilter === 'superadmin') {
            $roleFilter = '';
        }
        $query = User::with('roles:id,name', 'roles.permissions:id,name')
            ->whereDoesntHave('roles', fn ($roleQuery) => $roleQuery->where('name', 'superadmin'));

        if ($q !== '') {
            $like = '%'.$q.'%';
            $query->where(function ($builder) use ($like) {
                $builder->where('nama_lengkap', 'like', $like)
                    ->orWhere('kode_singkatan', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('departemen_default', 'like', $like)
                    ->orWhereHas('roles', fn ($roleQuery) => $roleQuery->where('name', 'like', $like));
            });
        }
        if ($roleFilter !== '') {
            $query->whereHas('roles', fn ($roleQuery) => $roleQuery->where('name', $roleFilter));
        }
        if ($statusFilter !== '') {
            $query->where('status', $statusFilter);
        }

        $users = $query->orderBy('nama_lengkap')->get()
            ->map(fn (User $item) => $this->userPayload($item))
            ->all();

        $paginator = $this->paginateRows($this->sortRows($users));

        $selectableIds = collect($paginator->items())->where('id', '!=', $user->id)->pluck('uuid')->all();
        $this->pruneSelection($selectableIds);

        return view('livewire.settings.users.index', [
            'selectableIds' => $selectableIds,
            'users' => $paginator->items(),
            'paginator' => $paginator,
            'roles' => array_values(array_filter($this->roleOptions(), fn (array $role) => $role['name'] !== 'superadmin')),
            'statuses' => self::USER_STATUSES,
            'filters' => ['q' => $q, 'role' => $roleFilter, 'status' => $statusFilter],
        ]);
    }

    protected function sortableColumns(): array
    {
        return [
            'name' => fn (array $user) => (string) $user['nama_lengkap'],
            'initial' => fn (array $user) => (string) $user['kode_singkatan'],
            'email' => fn (array $user) => (string) $user['email'],
            'department' => fn (array $user) => (string) $user['departemen_default'],
            'roles' => fn (array $user) => collect($user['roles'])->pluck('name')->implode(', '),
            'status' => fn (array $user) => AccountStatus::tryFrom($user['status'])?->label() ?? (string) $user['status'],
        ];
    }

    private function normalizeFilters(): void
    {
        $this->q = trim($this->q);
        $this->role = trim($this->role);
        $this->status = strtolower(trim($this->status));
        if (! in_array($this->status, self::USER_STATUSES, true)) {
            $this->status = '';
        }
    }
}
