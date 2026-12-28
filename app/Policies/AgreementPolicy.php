<?php

namespace App\Policies;

use App\Models\Agreement;
use App\Models\DocumentType;
use App\Models\User;

class AgreementPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('view-any-agreements');
    }

    public function view(User $user, Agreement $agreement): bool
    {
        if (! $user->checkPermissionTo('view-agreements')) {
            return false;
        }

        if ($user->isPrivileged()) {
            return true;
        }

        if (strtoupper((string) $agreement->doc_type) === DocumentType::DRAFTING_REVIEW) {
            return false;
        }

        return true;
    }

    public function create(User $user, string $docType = DocumentType::COOPERATION): bool
    {
        return $user->checkPermissionTo('create-agreements')
            && in_array(strtoupper($docType), $user->allowedDocTypes(), true);
    }

    public function update(User $user, Agreement $agreement): bool
    {
        return $this->view($user, $agreement) && $user->checkPermissionTo('edit-agreements');
    }

    public function delete(User $user, Agreement $agreement): bool
    {
        return $this->view($user, $agreement) && $user->checkPermissionTo('delete-agreements');
    }

    public function fillDocumentNumber(User $user): bool
    {
        return $user->isPrivileged() && $user->checkPermissionTo('edit-agreements');
    }

    public function manageDraftingDates(User $user, Agreement $agreement): bool
    {
        return $this->update($user, $agreement) && $agreement->doc_type === DocumentType::DRAFTING_REVIEW;
    }
}
