<?php

namespace App\Services\Agreements;

use App\Enums\ExpiryBand;
use Carbon\CarbonImmutable;

class ExpiryCalculator
{
    public function __construct(private readonly DateFormatter $dates = new DateFormatter) {}

    public function daysUntilExpiry(?string $date): int
    {
        $parsed = $this->dates->parse($date);
        if ($parsed === null) {
            return 9999;
        }

        $today = CarbonImmutable::today();
        $expiry = CarbonImmutable::parse($parsed)->startOfDay();

        return (int) $today->diffInDays($expiry, false);
    }

    public function expiryInfo(?string $date, bool $isNa): array
    {
        if ($isNa || trim((string) $date) === '' || trim((string) $date) === '0000-00-00' || $this->dates->isNa($date)) {
            return [
                'status' => 'active',
                'row_class' => 'row-active',
                'badge_class' => 'badge-active',
                'label' => 'Permanent / No Expiry (N/A)',
                'short_label' => 'N/A (Active)',
                'next_stage' => 'N/A',
                'days' => 9999,
            ];
        }

        $days = $this->daysUntilExpiry($date);

        if ($days < 0) {
            $ago = abs($days);

            return $this->info('expired', 'row-expired', 'badge-expired', "Expired ({$ago} days ago)", "EXPIRED ({$ago}d ago)", 'Expired', $days);
        }
        if ($days === 0) {
            return $this->info('warning', 'row-urgent', 'badge-h3', 'Expires Today! ⚠️', 'Expires Today ⚠️', 'Today', $days);
        }
        if ($days <= 3) {
            return $this->info('warning', 'row-urgent', 'badge-h3', "Urgent: {$days} Days Left ⚠️", "{$days} Days Left ⚠️", '3 Days Left', $days);
        }
        if ($days <= 7) {
            return $this->info('warning', 'row-warning', 'badge-h7', "Expiring Soon ({$days} Days Left)", "{$days} Days Left", '7 Days Left', $days);
        }
        if ($days <= 14) {
            return $this->info('warning', 'row-warning', 'badge-h14', "{$days} Days Left", "{$days} Days Left", '14 Days Left', $days);
        }
        if ($days <= 30) {
            return $this->info('warning', 'row-warning-soft', 'badge-h30', "{$days} Days Left", "{$days} Days Left", '30 Days Left', $days);
        }
        if ($days <= 60) {
            return $this->info('warning', 'row-warning-soft', 'badge-h60', "{$days} Days Left", "{$days} Days Left", '60 Days Left', $days);
        }
        if ($days <= 90) {
            return $this->info('warning', 'row-warning-soft', 'badge-h90', "{$days} Days Left", "{$days} Days Left", '90 Days Left', $days);
        }

        return $this->info('active', 'row-active', 'badge-active', "Active ({$days} Days Left)", "Active ({$days} days)", 'On Track', $days);
    }

    public function deadlineSchedule(?string $expiry, array $row): array
    {
        if (! empty($row['expiry_date_na']) || $this->dates->parse($expiry) === null) {
            return [];
        }

        $expiryDate = CarbonImmutable::parse($this->dates->parse($expiry))->startOfDay();
        $today = CarbonImmutable::today()->toDateString();
        $out = [];

        foreach ([90, 60, 30, 14, 7, 3, 0] as $milestone) {
            $target = $expiryDate->subDays($milestone);
            $ymd = $target->toDateString();
            $state = $ymd === $today ? 'today' : ($ymd < $today ? 'passed' : 'upcoming');
            $column = "notif_h{$milestone}_sent_at";

            $out["H-{$milestone}"] = [
                'milestone' => $milestone,
                'code' => "H-{$milestone}",
                'date_ymd' => $ymd,
                'date_text' => strtoupper($target->format('d M Y')),
                'state' => $state,
                'is_sent' => ! empty($row[$column]),
                'sent_at' => $row[$column] ?? null,
            ];
        }

        return $out;
    }

    public function bandFor(?string $date, bool $isNa): ExpiryBand
    {
        $isNa = $isNa || trim((string) $date) === '';
        $days = $isNa ? 9999 : $this->daysUntilExpiry($date);

        foreach (ExpiryBand::cases() as $band) {
            if ($band->matches($days, $isNa)) {
                return $band;
            }
        }

        return ExpiryBand::ALL;
    }

    private function info(string $status, string $rowClass, string $badgeClass, string $label, string $shortLabel, string $nextStage, int $days): array
    {
        return [
            'status' => $status,
            'row_class' => $rowClass,
            'badge_class' => $badgeClass,
            'label' => $label,
            'short_label' => $shortLabel,
            'next_stage' => $nextStage,
            'days' => $days,
        ];
    }
}
