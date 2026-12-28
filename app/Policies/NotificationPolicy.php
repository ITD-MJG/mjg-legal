<?php

namespace App\Policies;

use App\Models\DocumentType;
use App\Models\EmailNotification;
use App\Models\User;

class NotificationPolicy
{
    public function viewLog(User $user, EmailNotification $log): bool
    {
        if (! $user->checkPermissionTo('view-email-notifications')) {
            return false;
        }

        if ($user->isPrivileged()) {
            return true;
        }

        $agreement = $log->agreement;
        if ($agreement && strtoupper(trim((string) $agreement->doc_type)) === DocumentType::DRAFTING_REVIEW
            && ! in_array(DocumentType::DRAFTING_REVIEW, $user->allowedDocTypes(), true)) {
            return false;
        }

        return true;
    }

    public function clearLogs(User $user): bool
    {
        return $user->checkPermissionTo('delete-email-notifications');
    }

    public function runScan(User $user): bool
    {
        return $user->checkPermissionTo('create-email-notifications');
    }

    public function manageSmtp(User $user): bool
    {
        return $user->checkPermissionTo('edit-smtp-settings');
    }
}
