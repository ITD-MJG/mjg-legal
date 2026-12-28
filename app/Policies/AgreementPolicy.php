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

    public function viewAnyDrafting(User $user): bool
    {
        return $user->checkPermissionTo('view-any-drafting-reviews');
    }

    public function view(User $user, Agreement $agreement): bool
    {
        return $user->checkPermissionTo('view-'.$this->subject($agreement->doc_type));
    }

    public function create(User $user, string $docType = DocumentType::COOPERATION): bool
    {
        return $user->checkPermissionTo('create-'.$this->subject($docType))
            && in_array(strtoupper($docType), $user->allowedDocTypes(), true);
    }

    public function update(User $user, Agreement $agreement): bool
    {
        return $this->view($user, $agreement) && $user->checkPermissionTo('edit-'.$this->subject($agreement->doc_type));
    }

    public function delete(User $user, Agreement $agreement): bool
    {
        return $this->view($user, $agreement) && $user->checkPermissionTo('delete-'.$this->subject($agreement->doc_type));
    }

    public function fillDocumentNumber(User $user): bool
    {
        return $user->isPrivileged() && $user->checkPermissionTo('edit-agreements');
    }

    public function manageDraftingDates(User $user, Agreement $agreement): bool
    {
        return $this->update($user, $agreement) && $agreement->doc_type === DocumentType::DRAFTING_REVIEW;
    }

    /** Permission subject of a document type: drafting reviews are granted separately. */
    private function subject(?string $docType): string
    {
        return strtoupper(trim((string) $docType)) === DocumentType::DRAFTING_REVIEW ? 'drafting-reviews' : 'agreements';
    }
}
