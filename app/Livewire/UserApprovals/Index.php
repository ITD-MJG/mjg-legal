<?php

namespace App\Livewire\UserApprovals;

use App\Actions\Users\ApproveAccount;
use App\Actions\Users\CreateAccount;
use App\Actions\Users\DeleteAccount;
use App\Actions\Users\RejectAccount;
use App\Actions\Users\SetRole;
use App\Actions\Users\UpdateDepartments;
use App\Models\Department;
use App\Models\User;
use App\Support\Toast;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Account Approvals')]
class Index extends Component
{
    #[Url(as: 'tab', except: '')]
    public string $tab = '';

    #[Url(as: 'q', except: '')]
    public string $q = '';

    public bool $showCreate = false;

    public string $nama_lengkap = '';

    public string $kode_singkatan = '';

    public string $email = '';

    public string $departemen = 'ALL';

    public string $role = 'admin';

    public string $password = '';

    public string $password_confirm = '';

    public array $roleForm = [];

    public ?int $deptModalUserId = null;

    public array $deptSelection = [];

    public function mount(): void
    {
        $user = $this->currentUser();
        if (! $user) {
            $this->redirectRoute('login');

            return;
        }

        if (! $user->can('manage-user-approvals')) {
            $this->deny();

            return;
        }

        if ($this->q === '' && request()->filled('search')) {
            $this->q = trim((string) request()->query('search'));
        }

        $this->departemen = $this->defaultDepartment();

        $countPending = User::where('status', 'pending')->count();
        $tab = strtolower(trim($this->tab));
        if (! in_array($tab, ['pending', 'approved', 'rejected', 'all'], true)) {
            $this->tab = $countPending > 0 ? 'pending' : 'all';
        }
    }

    public function applySearch(): void
    {
        $this->q = trim($this->q);
    }

    public function openCreate(): void
    {
        $this->resetValidation();
        if ($this->departemen === '' || $this->departemen === 'ALL') {
            $this->departemen = $this->defaultDepartment();
        }
        $this->showCreate = true;
    }

    public function closeCreate(): void
    {
        $this->showCreate = false;
    }

    public function createAccount(): void
    {
        $actor = $this->authorizeAction('Access denied. Only Superadmin can create new accounts.', 'user.approvals');
        if (! $actor) {
            return;
        }

        $this->resetValidation();

        try {
            $created = app(CreateAccount::class)->execute([
                'nama_lengkap' => $this->nama_lengkap,
                'kode_singkatan' => $this->kode_singkatan,
                'email' => $this->email,
                'departemen' => $this->departemen,
                'role' => $this->role,
                'password' => $this->password,
                'password_confirm' => $this->password_confirm,
            ], $actor);
        } catch (ValidationException $e) {
            $first = collect($e->errors())->flatten()->first();
            Toast::error((string) ($first ?: 'Validation failed.'));
            $this->redirectRoute('user.approvals', ['tab' => 'approved']);

            return;
        }

        Toast::success("Account {$created->nama_lengkap} ({$created->kode_singkatan}) created and approved.");
        $this->resetCreateForm();
        $this->showCreate = false;
        $this->redirectRoute('user.approvals', ['tab' => 'approved']);
    }

    public function approve(int|string $userId): void
    {
        $actor = $this->authorizeAction();
        if (! $actor) {
            return;
        }

        $target = (new User)->resolveRouteBinding((string) $userId);
        if (! $target) {
            $this->redirectRoute('user.approvals');

            return;
        }

        app(ApproveAccount::class)->execute($target, $actor);
        Toast::success("Account {$target->nama_lengkap} ({$target->kode_singkatan}) has been APPROVED! Notification email dispatched. The user can now sign in.");
        $this->redirectRoute('user.approvals', ['tab' => 'approved']);
    }

    public function reject(int|string $userId): void
    {
        $actor = $this->authorizeAction();
        if (! $actor) {
            return;
        }

        $target = (new User)->resolveRouteBinding((string) $userId);
        if (! $target) {
            $this->redirectRoute('user.approvals');

            return;
        }

        app(RejectAccount::class)->execute($target, $actor);
        Toast::error("Account registration for {$target->nama_lengkap} ({$target->kode_singkatan}) has been REJECTED.");
        $this->redirectRoute('user.approvals', ['tab' => 'approved']);
    }

    public function delete(int|string $userId): void
    {
        $actor = $this->authorizeAction();
        if (! $actor) {
            return;
        }

        $target = (new User)->resolveRouteBinding((string) $userId);
        if (! $target) {
            $this->redirectRoute('user.approvals');

            return;
        }

        try {
            app(DeleteAccount::class)->execute($target, $actor);
        } catch (ValidationException $e) {
            $message = collect($e->errors())->flatten()->first() ?: 'You cannot delete your own currently active account.';
            Toast::error((string) $message);
            $this->redirectRoute('user.approvals', ['tab' => 'approved']);

            return;
        }

        Toast::success("Account {$target->nama_lengkap} ({$target->kode_singkatan}) deleted successfully.");
        $this->redirectRoute('user.approvals', ['tab' => 'approved']);
    }

    public function setRole(int|string $userId, ?string $newRole = null): void
    {
        $actor = $this->authorizeAction();
        if (! $actor) {
            return;
        }

        $target = (new User)->resolveRouteBinding((string) $userId);
        if (! $target) {
            $this->redirectRoute('user.approvals');

            return;
        }

        $selectedRole = $newRole
            ?? $this->roleForm[$target->id]
            ?? $this->roleForm[$userId]
            ?? $target->role
            ?? 'admin';

        $resolvedRole = app(SetRole::class)->execute($target, (string) $selectedRole, $actor);

        if ($resolvedRole === 'superadmin') {
            $message = "Account role for {$target->nama_lengkap} ({$target->kode_singkatan}) updated to SUPERADMIN. Full access including Create New Account.";
        } else {
            $message = "Account role for {$target->nama_lengkap} ({$target->kode_singkatan}) updated to ADMIN. Full access across all features (except Create New Account).";
        }

        Toast::success($message);
        $this->redirectRoute('user.approvals', ['tab' => 'approved']);
    }

    public function openDepartments(int|string $userId): void
    {
        $actor = $this->authorizeAction();
        if (! $actor) {
            return;
        }

        $target = (new User)->resolveRouteBinding((string) $userId);
        if (! $target) {
            $this->redirectRoute('user.approvals');

            return;
        }

        $this->deptModalUserId = $target->id;
        $this->deptSelection = $this->parseDepartmentSelection((string) ($target->allowed_departments ?? ''));

        if ($this->deptSelection === []) {
            $default = strtoupper(trim((string) ($target->departemen_default ?? '')));
            if ($default !== '' && $default !== 'ALL' && $default !== 'NONE') {
                $this->deptSelection = $this->parseDepartmentSelection($default);
            }
        }
    }

    public function closeDepartments(): void
    {
        $this->deptModalUserId = null;
        $this->deptSelection = [];
    }

    public function updateDepartments(int|string|null $userId = null, ?array $departments = null): void
    {
        $actor = $this->authorizeAction();
        if (! $actor) {
            return;
        }

        $resolvedUserId = $userId ?? $this->deptModalUserId;
        if ($resolvedUserId === null) {
            $this->redirectRoute('user.approvals');

            return;
        }

        $target = (new User)->resolveRouteBinding((string) $resolvedUserId);
        if (! $target) {
            $this->redirectRoute('user.approvals');

            return;
        }

        $raw = $departments ?? $this->deptSelection;
        $result = app(UpdateDepartments::class)->execute($target, is_array($raw) ? $raw : [], $actor);

        if ($result === []) {
            Toast::info("All department checkboxes for {$target->nama_lengkap} ({$target->kode_singkatan}) were cleared. This user can only view documents they created themselves.");
        } else {
            $list = implode(', ', $result);
            Toast::success("Department access for User {$target->nama_lengkap} ({$target->kode_singkatan}) updated: {$list}.");
        }

        $this->deptModalUserId = null;
        $this->deptSelection = [];
        $this->redirectRoute('user.approvals', ['tab' => 'approved']);
    }

    public function render()
    {
        $user = $this->currentUser();
        if (! $user || ! $user->can('manage-user-approvals')) {
            return view('livewire.user-approvals.index', [
                'countPending' => 0,
                'countApproved' => 0,
                'countRejected' => 0,
                'countTotal' => 0,
                'tab' => 'pending',
                'search' => '',
                'usersList' => [],
                'allDepartments' => [],
                'deptModalUser' => null,
            ]);
        }

        $countPending = User::where('status', 'pending')->count();
        $countApproved = User::where('status', 'approved')->count();
        $countRejected = User::where('status', 'rejected')->count();
        $countTotal = User::count();

        $tab = strtolower(trim($this->tab));
        if (! in_array($tab, ['pending', 'approved', 'rejected', 'all'], true)) {
            $tab = $countPending > 0 ? 'pending' : 'all';
        }

        $search = trim($this->q);

        $query = User::query();
        if ($tab !== 'all') {
            $query->where('status', $tab);
        }
        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(function ($q) use ($like) {
                $q->where('nama_lengkap', 'like', $like)
                    ->orWhere('kode_singkatan', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('departemen_default', 'like', $like);
            });
        }

        $usersList = $query
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->toArray();

        $allDepartments = Department::orderBy('id', 'asc')->get()->toArray();
        $deptModalUser = $this->deptModalUserId
            ? User::find($this->deptModalUserId)?->toArray()
            : null;

        return view('livewire.user-approvals.index', compact(
            'countPending',
            'countApproved',
            'countRejected',
            'countTotal',
            'tab',
            'search',
            'usersList',
            'allDepartments',
            'deptModalUser'
        ));
    }

    private function currentUser(): ?User
    {
        $user = Auth::user();

        return $user instanceof User ? $user : null;
    }

    private function authorizeAction(
        ?string $deniedMessage = null,
        string $redirectRoute = 'documents.index'
    ): ?User {
        $user = $this->currentUser();
        if (! $user) {
            $this->redirectRoute('login');

            return null;
        }

        if (! $user->can('manage-user-approvals')) {
            Toast::error($deniedMessage ?? 'Access denied. Account Approvals can only be accessed by a Superadmin.');
            $this->redirectRoute($redirectRoute);

            return null;
        }

        return $user;
    }

    private function deny(): void
    {
        Toast::error('Access denied. Account Approvals can only be accessed by a Superadmin.');
        $this->redirectRoute('documents.index');
    }

    private function defaultDepartment(): string
    {
        $code = Department::orderBy('id', 'asc')->value('kode_dept');

        return $code ? (string) $code : 'ALL';
    }

    private function resetCreateForm(): void
    {
        $this->resetValidation();
        $this->nama_lengkap = '';
        $this->kode_singkatan = '';
        $this->email = '';
        $this->departemen = $this->defaultDepartment();
        $this->role = 'admin';
        $this->password = '';
        $this->password_confirm = '';
    }

    private function parseDepartmentSelection(string $raw): array
    {
        return collect(explode(',', $raw))
            ->map(fn ($value) => strtoupper(trim((string) $value)))
            ->filter(fn ($value) => $value !== '' && $value !== 'ALL' && $value !== 'NONE')
            ->unique()
            ->values()
            ->all();
    }
}
