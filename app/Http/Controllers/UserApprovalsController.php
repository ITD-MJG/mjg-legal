<?php

namespace App\Http\Controllers;

use App\Actions\Users\ApproveAccount;
use App\Actions\Users\CreateAccount;
use App\Actions\Users\DeleteAccount;
use App\Actions\Users\RejectAccount;
use App\Actions\Users\SetRole;
use App\Actions\Users\UpdateDepartments;
use App\Http\Requests\UserApproval\CreateAccountRequest;
use App\Http\Requests\UserApproval\SetRoleRequest;
use App\Http\Requests\UserApproval\UpdateDepartmentsRequest;
use App\Models\Department;
use App\Models\User;
use App\Support\Toast;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class UserApprovalsController extends Controller
{
    public function index(Request $request)
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();
        if (! $user->can('manage-user-approvals')) {
            $this->flash('error', 'Access denied. Account Approvals can only be accessed by a Superadmin.');

            return redirect()->route('agreements.index');
        }

        $countPending = User::where('status', 'pending')->count();
        $countApproved = User::where('status', 'approved')->count();
        $countRejected = User::where('status', 'rejected')->count();
        $countTotal = User::count();

        $tab = strtolower(trim((string) $request->query('tab', '')));
        if ($tab === '') {
            $tab = $countPending > 0 ? 'pending' : 'all';
        }
        if (! in_array($tab, ['pending', 'approved', 'rejected', 'all'], true)) {
            $tab = $countPending > 0 ? 'pending' : 'all';
        }

        $search = trim((string) $request->query('q', $request->query('search', '')));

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

        return Inertia::render('UserApprovals/Index', compact(
            'countPending',
            'countApproved',
            'countRejected',
            'countTotal',
            'tab',
            'search',
            'usersList',
            'allDepartments'
        ));
    }

    public function createAccount(CreateAccountRequest $request, CreateAccount $action)
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        $actor = Auth::user();
        if (! $actor->can('manage-user-approvals')) {
            $this->flash('error', 'Access denied. Only Superadmin can create new accounts.');

            return redirect()->route('user.approvals');
        }

        $created = $action->execute($request->all(), $actor);

        $this->flash('success', "Account {$created->nama_lengkap} ({$created->kode_singkatan}) created and approved.");

        return redirect()->route('user.approvals', ['tab' => $request->query('tab', 'approved')]);
    }

    public function approve(Request $request, string $userId, ApproveAccount $action)
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        $actor = Auth::user();
        if (! $actor->can('manage-user-approvals')) {
            $this->flash('error', 'Access denied. Account Approvals can only be accessed by a Superadmin.');

            return redirect()->route('agreements.index');
        }

        $target = (new User)->resolveRouteBinding($userId);
        if (! $target) {
            return redirect()->route('user.approvals');
        }

        $action->execute($target, $actor);
        $this->flash('success', "Account {$target->nama_lengkap} ({$target->kode_singkatan}) has been APPROVED! Notification email dispatched. The user can now sign in.");

        return redirect()->route('user.approvals', ['tab' => $request->query('tab', 'approved')]);
    }

    public function reject(Request $request, string $userId, RejectAccount $action)
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        $actor = Auth::user();
        if (! $actor->can('manage-user-approvals')) {
            $this->flash('error', 'Access denied. Account Approvals can only be accessed by a Superadmin.');

            return redirect()->route('agreements.index');
        }

        $target = (new User)->resolveRouteBinding($userId);
        if (! $target) {
            return redirect()->route('user.approvals');
        }

        $action->execute($target, $actor);
        $this->flash('error', "Account registration for {$target->nama_lengkap} ({$target->kode_singkatan}) has been REJECTED.");

        return redirect()->route('user.approvals', ['tab' => $request->query('tab', 'approved')]);
    }

    public function delete(Request $request, string $userId, DeleteAccount $action)
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        $actor = Auth::user();
        if (! $actor->can('manage-user-approvals')) {
            $this->flash('error', 'Access denied. Account Approvals can only be accessed by a Superadmin.');

            return redirect()->route('agreements.index');
        }

        $target = (new User)->resolveRouteBinding($userId);
        if (! $target) {
            return redirect()->route('user.approvals');
        }

        try {
            $action->execute($target, $actor);
        } catch (ValidationException $e) {
            $message = collect($e->errors())->flatten()->first() ?: 'You cannot delete your own currently active account.';
            $this->flash('error', $message);

            return redirect()->route('user.approvals', ['tab' => $request->query('tab', 'approved')]);
        }

        $this->flash('success', "Account {$target->nama_lengkap} ({$target->kode_singkatan}) deleted successfully.");

        return redirect()->route('user.approvals', ['tab' => $request->query('tab', 'approved')]);
    }

    public function setRole(SetRoleRequest $request, string $userId, SetRole $action)
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        $actor = Auth::user();
        if (! $actor->can('manage-user-approvals')) {
            $this->flash('error', 'Access denied. Account Approvals can only be accessed by a Superadmin.');

            return redirect()->route('agreements.index');
        }

        $target = (new User)->resolveRouteBinding($userId);
        if (! $target) {
            return redirect()->route('user.approvals');
        }

        $newRole = $action->execute($target, (string) $request->input('new_role', 'admin'), $actor);

        if ($newRole === 'superadmin') {
            $message = "Account role for {$target->nama_lengkap} ({$target->kode_singkatan}) updated to SUPERADMIN. Full access including Create New Account.";
        } else {
            $message = "Account role for {$target->nama_lengkap} ({$target->kode_singkatan}) updated to ADMIN. Full access across all features (except Create New Account).";
        }
        $this->flash('success', $message);

        return redirect()->route('user.approvals', ['tab' => $request->query('tab', 'approved')]);
    }

    public function updateDepartments(UpdateDepartmentsRequest $request, string $userId, UpdateDepartments $action)
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        $actor = Auth::user();
        if (! $actor->can('manage-user-approvals')) {
            $this->flash('error', 'Access denied. Account Approvals can only be accessed by a Superadmin.');

            return redirect()->route('agreements.index');
        }

        $target = (new User)->resolveRouteBinding($userId);
        if (! $target) {
            return redirect()->route('user.approvals');
        }

        $raw = $request->input('departments', $request->input('allowed_departments', []));
        $departments = $action->execute($target, is_array($raw) ? $raw : [], $actor);

        if ($departments === []) {
            $this->flash('info', "All department checkboxes for {$target->nama_lengkap} ({$target->kode_singkatan}) were cleared. This user can only view documents they created themselves.");
        } else {
            $list = implode(', ', $departments);
            $this->flash('success', "Department access for User {$target->nama_lengkap} ({$target->kode_singkatan}) updated: {$list}.");
        }

        return redirect()->route('user.approvals', ['tab' => $request->query('tab', 'approved')]);
    }

    private function flash(string $type, string $message): void
    {
        Toast::flash($type, $message);
    }
}
