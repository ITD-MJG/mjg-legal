<?php

namespace App\Actions\Notifications;

use App\Services\Notifications\DeadlineScanner;

class RunNotificationScan
{
    public function execute(): array
    {
        return app(DeadlineScanner::class)->run(true);
    }
}
