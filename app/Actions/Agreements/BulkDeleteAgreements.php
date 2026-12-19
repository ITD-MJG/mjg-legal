<?php

namespace App\Actions\Agreements;

use App\Models\User;
use App\Services\Agreements\AgreementQuery;
use Illuminate\Support\Facades\DB;

class BulkDeleteAgreements
{
    public function execute(array $ids, User $user): int
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), fn (int $id): bool => $id > 0)));
        if ($ids === []) {
            return 0;
        }

        $query = app(AgreementQuery::class)->visibleTo(DB::table('agreements'), $user);

        return $query->whereIn('id', $ids)->delete();
    }
}
