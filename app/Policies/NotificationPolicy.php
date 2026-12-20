<?php

namespace App\Policies;

use App\Models\DocumentType;
use App\Models\EmailNotification;
use App\Models\NotificationRecipient;
use App\Models\User;

class NotificationPolicy
{
    public function manageRecipients(User $user): bool
    {
        return $user->checkPermissionTo('manage-notification-recipients');
    }

    public function toggleRecipient(User $user, NotificationRecipient $recipient): bool
    {
        if (! $this->manageRecipients($user)) {
            return false;
        }

        if ($user->isPrivileged()) {
            return true;
        }

        $allowedDepts = $user->allowedDepartments();
        if (in_array('ALL', $allowedDepts, true)) {
            return true;
        }

        $recDept = strtoupper(trim((string) $recipient->department));
        $recEmail = strtolower(trim((string) $recipient->email));
        $ownEmail = strtolower(trim((string) $user->email));

        return ($recDept !== '' && in_array($recDept, $allowedDepts, true))
            || (int) $recipient->added_by_user_id === (int) $user->id
            || ($ownEmail !== '' && $recEmail === $ownEmail);
    }

    public function deleteRecipient(User $user, NotificationRecipient $recipient): bool
    {
        return $this->toggleRecipient($user, $recipient);
    }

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
