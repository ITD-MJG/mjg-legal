<?php

namespace App\Policies;

use App\Models\DocumentType;
use App\Models\EmailNotification;
use App\Models\User;

class NotificationPolicy
{
    public function viewLog(User $user, EmailNotification $log): bool
    {
        if (! $user->checkPermissionTo('view-notifications')) {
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

        if ((int) $log->user_id === (int) $user->id) {
            return true;
        }

        if (strtoupper(trim((string) $log->recipient_code)) === strtoupper(trim((string) $user->kode_singkatan))) {
            return true;
        }

        $allowedDepts = $user->allowedDepartments();
        if (in_array('ALL', $allowedDepts, true)) {
            return true;
        }

        $agreement = $log->agreement;
        $agreementDept = strtoupper(trim((string) ($agreement->department ?? '')));

        return $agreementDept !== '' && in_array($agreementDept, $allowedDepts, true);
    }

    public function clearLogs(User $user): bool
    {
        return $user->checkPermissionTo('clear-all-notification-logs');
    }

    public function runScan(User $user): bool
    {
        return $user->checkPermissionTo('run-notification-scan');
    }

    public function manageSmtp(User $user): bool
    {
        return $user->checkPermissionTo('manage-smtp-settings');
    }
}
