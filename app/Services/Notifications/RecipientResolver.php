<?php

namespace App\Services\Notifications;

use App\Models\NotificationRecipient;
use App\Models\User;

class RecipientResolver
{
    public static function resolve(array $agreement): array
    {
        $targets = [];

        $creator = ! empty($agreement['created_by_user_id']) ? User::find($agreement['created_by_user_id']) : null;
        if (! $creator && ! empty($agreement['created_by_code'])) {
            $creator = User::where('kode_singkatan', $agreement['created_by_code'])->first();
        }

        if ($creator && ! empty($creator->email) && filter_var($creator->email, FILTER_VALIDATE_EMAIL)) {
            $emailKey = strtolower(trim($creator->email));
            $targets[$emailKey] = [
                'user_id' => (int) $creator->id,
                'email' => trim($creator->email),
                'kode_singkatan' => strtoupper((string) $creator->kode_singkatan),
                'nama_lengkap' => (string) $creator->nama_lengkap,
            ];
        }

        $dept = strtoupper(trim((string) ($agreement['department'] ?? '')));
        $subscribers = NotificationRecipient::where('is_active', true)
            ->where(function ($query) use ($dept) {
                $query->where('department', 'ALL');
                if ($dept !== '') {
                    $query->orWhere('department', $dept);
                }
            })
            ->get();

        foreach ($subscribers as $subscriber) {
            $emailKey = strtolower(trim((string) $subscriber->email));
            if ($emailKey === '' || ! filter_var($emailKey, FILTER_VALIDATE_EMAIL) || isset($targets[$emailKey])) {
                continue;
            }

            $targets[$emailKey] = [
                'user_id' => (int) ($subscriber->added_by_user_id ?: ($creator->id ?? 0)),
                'email' => $emailKey,
                'kode_singkatan' => 'ALERT',
                'nama_lengkap' => (string) ($subscriber->label ?: $emailKey),
            ];
        }

        return array_values($targets);
    }
}
