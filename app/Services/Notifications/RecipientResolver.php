<?php

namespace App\Services\Notifications;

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

        return array_values($targets);
    }
}
