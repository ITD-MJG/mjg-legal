<?php

namespace App\Actions\Agreements;

use App\Models\Agreement;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class BulkDeleteAgreements
{
    public function execute(array $ids, User $user): int
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), fn (int $id): bool => $id > 0)));
        if ($ids === []) {
            return 0;
        }

        $allowed = Agreement::whereIn('id', $ids)->get()
            ->filter(fn (Agreement $agreement): bool => $user->can('delete', $agreement))
            ->modelKeys();

        return DB::table('agreements')->whereIn('id', $allowed)->delete();
    }
}
