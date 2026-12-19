<?php

namespace App\Services\Notifications;

use App\Enums\NotificationMilestone;
use App\Models\Agreement;
use App\Services\Agreements\ExpiryCalculator;
use Throwable;

class DeadlineScanner
{
    public function __construct(
        private readonly NotificationDispatcher $dispatcher,
        private readonly ExpiryCalculator $expiry,
    ) {}

    public function run(bool $force = false): array
    {
        $results = [];

        try {
            if (! $force) {
                $lastRun = cache()->get('medquest_last_auto_notify');
                if ($lastRun && (time() - (int) $lastRun) < 300) {
                    return [];
                }
                cache()->put('medquest_last_auto_notify', time(), 600);
            }

            $query = Agreement::where('expiry_date_na', 0)
                ->whereNotNull('expiry_date')
                ->where(function ($builder) {
                    $builder->whereNull('status_proses')
                        ->orWhereNotIn('status_proses', ['SELESAI', 'CANCELED']);
                });

            foreach ($query->get() as $agreement) {
                $days = $this->expiry->daysUntilExpiry($agreement->expiry_date);
                $dueStage = NotificationMilestone::resolveForDays($days);
                if ($dueStage === null) {
                    continue;
                }

                $result = $this->dispatcher->dispatchAgreementNotification($agreement, $dueStage->value, false);
                if (! empty($result['results'])) {
                    foreach ($result['results'] as $item) {
                        if (! empty($item['success'])) {
                            $results[] = $item;
                        }
                    }
                } elseif (! empty($result['success'])) {
                    $results[] = $result;
                }
            }
        } catch (Throwable) {
        }

        return $results;
    }
}
