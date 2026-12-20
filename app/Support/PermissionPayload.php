<?php

namespace App\Support;

use App\Models\User;

class PermissionPayload
{
    public static function for(User $user): array
    {
        return [
            'isSuperadmin' => $user->isPrivileged(),
            'isStrictSuperadmin' => $user->isStrictSuperadmin(),
            'allowedDocTypes' => $user->allowedDocTypes(),
            'allowedDepartments' => $user->allowedDepartments(),
            'canImport' => $user->can('import-agreements'),
            'canViewNotifications' => $user->can('view-notifications'),
            'canManageUsers' => $user->can('manage-user-approvals'),
            'canManageSmtp' => $user->can('manage-smtp-settings'),
            'canRunScan' => $user->can('run-notification-scan'),
            'canClearAllLogs' => $user->can('clear-all-notification-logs'),
            'canManageDepartments' => $user->can('manage-departments'),
            'canManageDocumentTypes' => $user->can('manage-document-types'),
            'canUseDraftingReview' => $user->can('use-drafting-review-doc-type'),
            'canFillDocumentNumber' => $user->can('fill-document-number'),
        ];
    }
}
