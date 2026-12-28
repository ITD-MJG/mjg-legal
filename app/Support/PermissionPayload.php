<?php

namespace App\Support;

use App\Models\Agreement;
use App\Models\DocumentType;
use App\Models\User;

class PermissionPayload
{
    public static function for(User $user): array
    {
        return [
            'isSuperadmin' => $user->isPrivileged(),
            'isStrictSuperadmin' => $user->isStrictSuperadmin(),
            'allowedDocTypes' => $user->allowedDocTypes(),
            'canViewAgreements' => $user->can('view-any-agreements'),
            'canImport' => $user->can('create-agreements'),
            'canViewCompanies' => $user->can('view-any-companies'),
            'canViewDepartments' => $user->can('view-any-departments'),
            'canViewNotifications' => $user->can('view-any-email-notifications'),
            'canManageUsers' => $user->can('view-any-users'),
            'canManageSmtp' => $user->can('view-any-smtp-settings'),
            'canRunScan' => $user->can('create-email-notifications'),
            'canClearAllLogs' => $user->can('delete-email-notifications'),
            'canManageDepartments' => $user->can('create-departments'),
            'canManageDocumentTypes' => $user->can('view-any-document-types'),
            'canUseDraftingReview' => in_array(DocumentType::DRAFTING_REVIEW, $user->allowedDocTypes(), true),
            'canFillDocumentNumber' => $user->can('fillDocumentNumber', Agreement::class),
        ];
    }
}
