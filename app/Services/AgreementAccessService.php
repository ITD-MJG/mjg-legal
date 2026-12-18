<?php

namespace App\Services;

class AgreementAccessService
{
    public function applyScope($query, string $alias = '')
    {
        $prefix = $alias !== '' ? $alias . '.' : '';
        $user   = current_user();

        if (is_superadmin()) {
            return $query;
        }

        $query->where(function ($q) use ($prefix) {
            $q->where($prefix . 'doc_type', '!=', 'DRAFTING_REVIEW')
              ->orWhereNull($prefix . 'doc_type');
        });

        $uId          = (int) ($user['id'] ?? 0);
        $uCode        = strtoupper(trim((string) ($user['kode_singkatan'] ?? '')));
        $allowedDepts = get_user_allowed_departments($user);

        if (in_array('ALL', $allowedDepts, true)) {
            return $query;
        }

        return $query->where(function ($q) use ($prefix, $uId, $uCode, $allowedDepts) {
            $q->where($prefix . 'created_by_user_id', $uId)
              ->orWhere($prefix . 'created_by_code', $uCode);

            if (!empty($allowedDepts)) {
                $q->orWhereIn($prefix . 'department', $allowedDepts);
            }
        });
    }
}
