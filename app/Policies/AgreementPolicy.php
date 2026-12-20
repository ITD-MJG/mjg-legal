<?php

namespace App\Policies;

use App\Models\Agreement;
use App\Models\DocumentType;
use App\Models\User;

class AgreementPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('manage-agreements');
    }

    public function view(User $user, Agreement $agreement): bool
    {
        if (! $user->checkPermissionTo('manage-agreements')) {
            return false;
        }

        if ($user->isPrivileged()) {
            return true;
        }

        if (strtoupper((string) $agreement->doc_type) === DocumentType::DRAFTING_REVIEW) {
            return false;
        }

        $allowedDepts = $user->allowedDepartments();
        if (in_array('ALL', $allowedDepts, true)) {
            return true;
        }

        $docDept = strtoupper(trim((string) $agreement->department));

        return (int) $agreement->created_by_user_id === (int) $user->id
            || strtoupper(trim((string) $agreement->created_by_code)) === strtoupper(trim((string) $user->kode_singkatan))
            || ($docDept !== '' && in_array($docDept, $allowedDepts, true));
    }

    public function create(User $user, string $docType = DocumentType::COOPERATION): bool
    {
        return $user->checkPermissionTo('manage-agreements')
            && in_array(strtoupper($docType), $user->allowedDocTypes(), true);
    }

    public function update(User $user, Agreement $agreement): bool
    {
        return $this->view($user, $agreement);
    }

    public function delete(User $user, Agreement $agreement): bool
    {
        return $this->view($user, $agreement);
    }

    public function fillDocumentNumber(User $user): bool
    {
        return $user->checkPermissionTo('fill-document-number');
    }

    public function manageDraftingDates(User $user, Agreement $agreement): bool
    {
        return $this->update($user, $agreement) && $agreement->doc_type === DocumentType::DRAFTING_REVIEW;
    }

    public function manageDepartments(User $user): bool
    {
        return $user->checkPermissionTo('manage-departments');
    }
}
