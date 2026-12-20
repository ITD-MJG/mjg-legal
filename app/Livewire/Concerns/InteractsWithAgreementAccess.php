<?php

namespace App\Livewire\Concerns;

use App\Models\Agreement;
use App\Models\User;
use App\Services\Agreements\AgreementQuery;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

trait InteractsWithAgreementAccess
{
    protected function currentUser(): ?User
    {
        $user = Auth::user();

        return $user instanceof User ? $user : null;
    }

    protected function findVisibleAgreement(User $user, string $lookup): ?Agreement
    {
        if ($lookup === '') {
            return null;
        }

        $agreement = (new Agreement)->resolveRouteBinding($lookup);
        if (! $agreement) {
            return null;
        }

        $visible = app(AgreementQuery::class)
            ->visibleTo(DB::table('agreements'), $user)
            ->where('id', $agreement->id)
            ->exists();

        return $visible ? $agreement : null;
    }
}
