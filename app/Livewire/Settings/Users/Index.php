<?php

namespace App\Livewire\Settings\Users;

use App\Actions\Users\DeleteAccount;
use App\Livewire\Concerns\InteractsWithUserManagement;
use App\Models\User;
use App\Support\Toast;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

#[Layout('components.layouts.app')]
#[Title('Users')]
class Index extends Component
{
    use InteractsWithUserManagement;

    #[Url(as: 'q', except: '')]
    public string $q = '';

    #[Url(as: 'role', except: '')]
    public string $role = '';

    #[Url(as: 'status', except: '')]
    public string $status = '';

    public function mount(): void
    {
        $this->authorizeUserManagement();
        $this->normalizeFilters();
    }

    public function applyFilters(): void
    {
        $this->normalizeFilters();
    }

    public function resetFilters(): void
    {
        $this->q = '';
        $this->role = '';
        $this->status = '';
    }

    public function setStatus(string $uuid, string $status): void
    {
        $actor = $this->authorizeUserManagement();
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
        Toast::success("User {$status}.");
    }

    public function resetPassword(string $uuid): void
    {
        $actor = $this->authorizeUserManagement();
        $target = $actor ? (new User)->resolveRouteBinding($uuid) : null;
        // Own password is changed via "Change My Password".
        if (! $target || $target->is($actor)) {
            return;
        }

        $target->forceFill([
            'password' => User::DEFAULT_PASSWORD,
            'remember_token' => Str::random(60),
        ])->save();
        Toast::success('Password reset to '.User::DEFAULT_PASSWORD);
    }

    public function delete(string $uuid): void
    {
        $actor = $this->authorizeUserManagement();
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
            $message = collect($e->errors())->flatten()->first() ?: 'Unable to delete this user.';
            Toast::error((string) $message);
            $this->redirectRoute('settings.users.index');

            return;
        } catch (AuthorizationException) {
            Toast::error('Access denied. Settings can only be accessed by a Superadmin.');
            $this->redirectRoute('documents.index');

            return;
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Toast::success('User deleted successfully.');
        $this->redirectRoute('settings.users.index');
    }

    public function render()
    {
        $user = $this->currentManagementUser();
        if (! $user || ! $user->can('manage-user-approvals')) {
            return view('livewire.settings.users.index', [
                'users' => [],
                'roles' => [],
                'statuses' => self::USER_STATUSES,
                'summary' => [
                    'total_users' => 0,
                    'approved_users' => 0,
                    'pending_users' => 0,
                    'rejected_users' => 0,
                    'total_roles' => 0,
                ],
                'filters' => ['q' => '', 'role' => '', 'status' => ''],
            ]);
        }

        $q = trim($this->q);
        $roleFilter = trim($this->role);
        $statusFilter = strtolower(trim($this->status));
        if (! in_array($statusFilter, self::USER_STATUSES, true)) {
            $statusFilter = '';
        }

        $query = User::with('roles:id,name', 'roles.permissions:id,name');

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

        return view('livewire.settings.users.index', [
            'users' => $users,
            'roles' => $this->roleOptions(),
            'statuses' => self::USER_STATUSES,
            'summary' => [
                'total_users' => User::count(),
                'approved_users' => User::where('status', 'approved')->count(),
                'pending_users' => User::where('status', 'pending')->count(),
                'rejected_users' => User::where('status', 'rejected')->count(),
                'total_roles' => Role::count(),
            ],
            'filters' => ['q' => $q, 'role' => $roleFilter, 'status' => $statusFilter],
        ]);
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
