<?php

namespace App\Livewire\Concerns;

use App\Models\User;
use App\Support\Toast;
use Illuminate\Support\Facades\Auth;

trait InteractsWithDepartmentManagement
{
    abstract protected function managementDeniedMessage(): string;

    protected function currentManagementUser(): ?User
    {
        $user = Auth::user();

        return $user instanceof User ? $user : null;
    }

    protected function authorizeManagementPage(string $permission): bool
    {
        $user = $this->currentManagementUser();
        if (! $user) {
            $this->redirectRoute('login');

            return false;
        }

        if (! $user->can($permission)) {
            Toast::error($this->managementDeniedMessage());
            $this->redirectRoute('documents.index');

            return false;
        }

        return true;
    }
}
