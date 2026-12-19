<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\Layout\LayoutDataBuilder;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function __construct(private LayoutDataBuilder $layout) {}

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        $user = $request->user();

        return array_merge(parent::share($request), [
            'auth' => fn () => [
                'user' => $user instanceof User ? $this->userPayload($user) : null,
            ],
            'flash' => fn () => session('medquest_flash'),
            'layout' => fn () => $user instanceof User ? $this->layout->forRequest($request, $user, '') : null,
            'permissions' => fn () => $user instanceof User ? $this->permissionsPayload($user) : null,
        ]);
    }

    private function userPayload(User $user): array
    {
        return [
            'id' => $user->id,
            'nama_lengkap' => $user->nama_lengkap,
            'kode_singkatan' => strtoupper((string) $user->kode_singkatan),
            'email' => $user->email,
            'departemen_default' => $user->departemen_default,
            'allowed_departments' => $user->allowed_departments,
            'role' => $user->role,
            'status' => $user->status,
        ];
    }

    private function permissionsPayload(User $user): array
    {
        return [
            'isSuperadmin' => $user->isPrivileged(),
            'isStrictSuperadmin' => $user->isStrictSuperadmin(),
            'allowedDocTypes' => $user->allowedDocTypes(),
            'allowedDepartments' => $user->allowedDepartments(),
            'canImport' => $user->can('import-agreements'),
            'canManageUsers' => $user->can('manage-user-approvals'),
            'canManageSmtp' => $user->can('manage-smtp-settings'),
            'canRunScan' => $user->can('run-notification-scan'),
            'canClearAllLogs' => $user->can('clear-all-notification-logs'),
            'canManageDepartments' => $user->can('manage-departments'),
            'canUseDraftingReview' => $user->can('use-drafting-review-doc-type'),
            'canFillDocumentNumber' => $user->can('fill-document-number'),
        ];
    }
}
