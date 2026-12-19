<?php

namespace App\Actions\Users;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

class UpdateDepartments
{
    public function execute(User $target, array $rawDepartments, User $actor): array
    {
        if (! $actor->can('manage-user-approvals')) {
            throw new AuthorizationException;
        }

        $departments = collect($rawDepartments)
            ->map(fn ($dept) => strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', trim((string) $dept))))
            ->filter()
            ->unique()
            ->values()
            ->all();

        if ($departments !== []) {
            $target->update([
                'allowed_departments' => implode(',', $departments),
                'departemen_default' => $departments[0],
            ]);
        } else {
            $target->update(['allowed_departments' => 'NONE']);
        }

        return $departments;
    }
}
