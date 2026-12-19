<?php

namespace App\Actions\Agreements;

use App\Models\Agreement;

class DeleteAgreement
{
    public function execute(Agreement $agreement): void
    {
        $agreement->delete();
    }
}
