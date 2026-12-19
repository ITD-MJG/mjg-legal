<?php

namespace App\Http\Controllers;

use App\Models\Agreement;
use App\Models\AgreementHistory;
use App\Models\Department;
use App\Models\NotificationRecipient;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Spatie\Permission\PermissionRegistrar;

class UserApprovalsController extends Controller
{
    public function index(Request $request)
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }
        if (! is_strict_superadmin()) {
            set_flash('error', 'Access denied. Account Approvals can only be accessed by a Superadmin.');

            return redirect()->route('agreements.index');
        }

        $countPending = User::where('status', 'pending')->count();
        $countApproved = User::where('status', 'approved')->count();
        $countRejected = User::where('status', 'rejected')->count();
        $countTotal = User::count();

        $tab = (string) $request->query('tab', $countPending > 0 ? 'pending' : 'all');
        $search = trim((string) $request->query('q', ''));

        $qUsers = User::query();
        if (in_array($tab, ['pending', 'approved', 'rejected'], true)) {
            $qUsers->where('status', $tab);
        }
        if ($search !== '') {
            $like = "%{$search}%";
            $qUsers->where(function ($q) use ($like) {
                $q->where('nama_lengkap', 'like', $like)
                    ->orWhere('kode_singkatan', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('departemen_default', 'like', $like);
            });
        }

        $usersList = $qUsers
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END ASC")
            ->orderByDesc('created_at')
            ->get()
            ->map->toArray()
            ->all();

        $allDepartments = Department::orderBy('id', 'asc')->get()->map->toArray()->all();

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

    public function createAccount(Request $request)
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }
        if (! is_strict_superadmin()) {
            set_flash('error', 'Access denied. Only Superadmin can create new accounts.');

            return redirect()->route('user.approvals');
        }

        $nama_lengkap = trim((string) $request->input('nama_lengkap', ''));
        $kode_singkatan = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', trim((string) $request->input('kode_singkatan', ''))));
        $departemen = strtoupper(trim((string) $request->input('departemen', 'ALL')));
        $email = strtolower(trim((string) $request->input('email', '')));
        $password = (string) $request->input('password', '');
        $password_confirm = (string) $request->input('password_confirm', '');
        $rawRole = strtolower(trim((string) $request->input('role', 'admin')));
        $validRoles = ['superadmin', 'admin'];
        $newRole = in_array($rawRole, $validRoles, true) ? $rawRole : 'admin';
        $departemen = $departemen !== '' ? $departemen : 'ALL';

        if ($nama_lengkap === '' || $kode_singkatan === '' || $departemen === '' || $password === '') {
            set_flash('error', 'Full Name, Initial Code, Department, and Password are required.');
        } elseif ($email !== '' && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            set_flash('error', 'Invalid Email Address format.');
        } elseif (strlen($kode_singkatan) < 2 || strlen($kode_singkatan) > 10) {
            set_flash('error', 'Initial Code must be between 2 and 10 characters.');
        } elseif (strlen($password) < 6) {
            set_flash('error', 'Password must be at least 6 characters.');
        } elseif ($password !== $password_confirm) {
            set_flash('error', 'Password confirmation does not match.');
        } else {
            $existing = User::where('kode_singkatan', $kode_singkatan)
                ->when($email !== '', fn ($q) => $q->orWhere('email', $email))
                ->first();
            if ($existing) {
                set_flash('error', ($email !== '' && strtolower((string) $existing->email) === $email)
                    ? 'Email address <strong>'.e($email).'</strong> is already registered.'
                    : 'Initial code <strong>'.e($kode_singkatan).'</strong> is already in use.');
            } else {
                $createdUser = User::create([
                    'nama_lengkap' => $nama_lengkap,
                    'kode_singkatan' => $kode_singkatan,
                    'email' => $email !== '' ? $email : null,
                    'password' => Hash::make($password),
                    'departemen_default' => $departemen,
                    'role' => $newRole,
                    'status' => 'approved',
                ]);
                $createdUser->assignRole($newRole);
                set_flash('success', 'Account <strong>'.e($createdUser->nama_lengkap).' ('.e($createdUser->kode_singkatan).')</strong> created and approved.');

                return redirect()->route('user.approvals', ['tab' => 'approved']);
            }
        }

        return redirect()->route('user.approvals', ['tab' => (string) $request->query('tab', 'approved')]);
    }

    public function approve(Request $request, int $userId)
    {
        return $this->handleAction($request, $userId, 'approve');
    }

    public function reject(Request $request, int $userId)
    {
        return $this->handleAction($request, $userId, 'reject');
    }

    public function delete(Request $request, int $userId)
    {
        return $this->handleAction($request, $userId, 'delete');
    }

    public function setRole(Request $request, int $userId)
    {
        return $this->handleAction($request, $userId, 'set_role');
    }

    public function updateDepartments(Request $request, int $userId)
    {
        return $this->handleAction($request, $userId, 'update_departments');
    }

    private function handleAction(Request $request, int $targetId, string $action)
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }
        if (! is_strict_superadmin()) {
            set_flash('error', 'Access denied. Account Approvals can only be accessed by a Superadmin.');

            return redirect()->route('agreements.index');
        }
        $currentUser = current_user();
        $targetUser = User::find($targetId);
        if ($targetUser) {
            $targetName = e($targetUser->nama_lengkap);
            $targetCode = e($targetUser->kode_singkatan);

            if ($action === 'approve') {
                $targetUser->update(['status' => 'approved']);
                try {
                    if (! empty($targetUser->email) && filter_var($targetUser->email, FILTER_VALIDATE_EMAIL)) {
                        $uDept = strtoupper(trim((string) ($targetUser->departemen_default ?: 'ALL'))) ?: 'ALL';
                        NotificationRecipient::firstOrCreate(
                            ['email' => strtolower(trim($targetUser->email)), 'department' => $uDept],
                            [
                                'label' => $targetUser->nama_lengkap.' ('.$targetUser->kode_singkatan.')',
                                'is_active' => true,
                                'added_by_user_id' => (int) ($currentUser['id'] ?? $targetUser->id),
                            ]
                        );
                    }
                    NotificationService::dispatchUserApprovedNotification($targetUser);
                    cache()->forget('medquest_last_auto_notify');
                    NotificationService::runAutoExpiryNotifications(true);
                } catch (\Throwable $e) {
                }
                set_flash('success', "Account <strong>{$targetName} ({$targetCode})</strong> has been <strong>APPROVED</strong>! Notification email dispatched. The user can now sign in.");
            } elseif ($action === 'reject') {
                $targetUser->update(['status' => 'rejected']);
                set_flash('error', "Account registration for <strong>{$targetName} ({$targetCode})</strong> has been <strong>REJECTED</strong>.");
            } elseif ($action === 'delete') {
                if ($targetId === (int) $currentUser['id']) {
                    set_flash('error', 'You cannot delete your own currently active account.');
                } else {
                    $fallbackId = (int) $currentUser['id'];
                    Agreement::where('created_by_user_id', $targetId)->update(['created_by_user_id' => $fallbackId]);
                    AgreementHistory::where('user_id', $targetId)->update(['user_id' => $fallbackId]);
                    NotificationRecipient::where('added_by_user_id', $targetId)->update(['added_by_user_id' => $fallbackId]);
                    $targetUser->delete();
                    set_flash('success', "Account <strong>{$targetName} ({$targetCode})</strong> deleted successfully.");
                }
            } elseif ($action === 'set_role') {
                $rawRole = strtolower(trim((string) $request->input('new_role', 'admin')));
                $validRoles = is_strict_superadmin()
                    ? ['superadmin', 'admin']
                    : ['admin'];
                $newRole = in_array($rawRole, $validRoles, true) ? $rawRole : 'admin';
                $targetUser->update(['role' => $newRole, 'departemen_default' => 'ALL']);
                $targetUser->syncRoles([$newRole]);
                app(PermissionRegistrar::class)->forgetCachedPermissions();

                if ($newRole === 'superadmin') {
                    set_flash('success', "Account role for <strong>{$targetName} ({$targetCode})</strong> updated to <strong>SUPERADMIN</strong>. Full access including Create New Account.");
                } else {
                    set_flash('success', "Account role for <strong>{$targetName} ({$targetCode})</strong> updated to <strong>ADMIN</strong>. Full access across all features (except Create New Account).");
                }
            } elseif ($action === 'update_departments') {
                $rawDepts = (array) $request->input('departments', []);
                $cleanDepts = array_values(array_unique(array_filter(array_map(function ($d) {
                    return strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', trim((string) $d)));
                }, $rawDepts))));

                if (! empty($cleanDepts)) {
                    $allowedStr = implode(',', $cleanDepts);
                    $targetUser->update([
                        'allowed_departments' => $allowedStr,
                        'departemen_default' => $cleanDepts[0],
                    ]);
                    set_flash('success', "Department access for User <strong>{$targetName} ({$targetCode})</strong> updated: <strong>".implode(', ', $cleanDepts).'</strong>.');
                } else {
                    $targetUser->update(['allowed_departments' => 'NONE']);
                    set_flash('info', "All department checkboxes for <strong>{$targetName} ({$targetCode})</strong> were cleared. This user can only view documents they created themselves.");
                }
            }
        }

        $tab = (string) $request->query('tab', 'approved');

        return redirect()->route('user.approvals', ['tab' => $tab]);
    }
}
