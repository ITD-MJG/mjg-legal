<?php

use Illuminate\Support\Facades\Auth;

if (!defined('DEADLINE_MILESTONES')) {
    define('DEADLINE_MILESTONES', [90, 60, 30, 14, 7, 3, 0]);
}

if (!function_exists('base_url')) {
    function base_url(string $path = ''): string
    {
        return rtrim(url('/'), '/') . ($path !== '' ? '/' . ltrim($path, '/') : '');
    }
}

if (!function_exists('is_logged_in')) {
    function is_logged_in(): bool
    {
        return Auth::check();
    }
}

if (!function_exists('current_user')) {
    function current_user(): ?array
    {
        $user = Auth::user();
        if (!$user) {
            return null;
        }
        return [
            'id'                  => $user->id,
            'nama_lengkap'        => $user->nama_lengkap,
            'kode_singkatan'      => strtoupper((string) $user->kode_singkatan),
            'email'               => $user->email,
            'departemen_default'  => $user->departemen_default,
            'allowed_departments' => $user->allowed_departments ?? null,
            'role'                => $user->role,
            'status'              => $user->status,
        ];
    }
}

if (!function_exists('get_user_allowed_departments')) {
    function get_user_allowed_departments(?array $userRow): array
    {
        if (!$userRow) {
            return [];
        }
        $role = strtolower(trim((string) ($userRow['role'] ?? 'user')));
        if (in_array($role, ['superadmin', 'admin'], true)) {
            return ['ALL'];
        }

        $rawAllowed = $userRow['allowed_departments'] ?? null;
        if ($rawAllowed !== null && trim((string) $rawAllowed) !== '') {
            $trimmed = strtoupper(trim((string) $rawAllowed));
            if ($trimmed === 'NONE') {
                return [];
            }
            return array_values(array_filter(array_map('trim', explode(',', $trimmed))));
        }

        $defaultDept = strtoupper(trim((string) ($userRow['departemen_default'] ?? '')));
        if ($defaultDept === '' || $defaultDept === 'NONE') {
            return [];
        }
        if ($defaultDept === 'ALL') {
            return ['ALL'];
        }

        return array_values(array_filter(array_map('trim', explode(',', $defaultDept))));
    }
}

if (!function_exists('is_superadmin')) {
    function is_superadmin(): bool
    {
        $user = Auth::user();
        if (!$user) {
            return false;
        }
        return $user->isSuperadmin();
    }
}

if (!function_exists('is_strict_superadmin')) {
    function is_strict_superadmin(?array $userRow = null): bool
    {
        $row = $userRow ?? current_user();
        if (!$row) {
            return false;
        }
        return strtolower(trim((string) ($row['role'] ?? ''))) === 'superadmin';
    }
}

if (!function_exists('is_drafting_review')) {
    function is_drafting_review(?array $userRow = null): bool
    {
        return false;
    }
}

if (!function_exists('get_allowed_doc_types')) {
    function get_allowed_doc_types(?array $userRow = null): array
    {
        $row = $userRow ?? current_user();
        if (!$row) {
            return ['COOPERATION', 'COMPANY', 'PRINCIPAL'];
        }
        $role = strtolower(trim((string) ($row['role'] ?? 'admin')));
        if (in_array($role, ['superadmin', 'admin'], true)) {
            return ['COOPERATION', 'COMPANY', 'PRINCIPAL', 'DRAFTING_REVIEW'];
        }
        return ['COOPERATION', 'COMPANY', 'PRINCIPAL'];
    }
}

if (!function_exists('can_access_doc_type')) {
    function can_access_doc_type(?string $docType, ?array $userRow = null): bool
    {
        $type = strtoupper(trim((string) ($docType ?: 'COOPERATION')));
        return in_array($type, get_allowed_doc_types($userRow), true);
    }
}

if (!function_exists('set_flash')) {
    function set_flash(string $type, string $message): void
    {
        session()->flash('medquest_flash', [
            'type'    => $type,
            'message' => $message,
        ]);
    }
}

if (!function_exists('get_flash')) {
    function get_flash(): ?array
    {
        return session('medquest_flash');
    }
}

if (!function_exists('get_doc_type_meta')) {
    function get_doc_type_meta(?string $doc_type): array
    {
        $type = strtoupper(trim($doc_type ?: 'COOPERATION'));
        return match ($type) {
            'COMPANY' => [
                'code'         => 'COMPANY',
                'title'        => 'ORIGINAL COMPANY DOCUMENT',
                'short_title'  => 'ORIGINAL COMPANY DOC',
                'form_no'      => 'MJG-FOR-LAC.12-001-04',
                'badge_bg'     => '#f0fdf4',
                'badge_color'  => '#166534',
                'badge_border' => '#bbf7d0',
            ],
            'PRINCIPAL' => [
                'code'         => 'PRINCIPAL',
                'title'        => 'LOG OF PRINCIPAL DOCUMENT',
                'short_title'  => 'PRINCIPAL DOCUMENT',
                'form_no'      => 'MJG-FOR-LAC.12-001-09',
                'badge_bg'     => '#faf5ff',
                'badge_color'  => '#6b21a8',
                'badge_border' => '#e9d5ff',
            ],
            'DRAFTING_REVIEW' => [
                'code'         => 'DRAFTING_REVIEW',
                'title'        => 'LOG OF REQUESTED DRAFTING OR REVIEW AGREEMENT AND COMPANY DOCUMENTS',
                'short_title'  => 'DRAFTING / REVIEW LOG',
                'form_no'      => 'MJG-FOR-LAC.12-001-02',
                'badge_bg'     => '#fff7ed',
                'badge_color'  => '#c2410c',
                'badge_border' => '#fed7aa',
            ],
            default => [
                'code'         => 'COOPERATION',
                'title'        => 'LOG OF COOPERATION AGREEMENT',
                'short_title'  => 'COOPERATION AGREEMENT',
                'form_no'      => 'MJG-FOR-LAC.12-001-03',
                'badge_bg'     => '#eff6ff',
                'badge_color'  => '#1e40af',
                'badge_border' => '#bfdbfe',
            ],
        };
    }
}

if (!function_exists('parse_date_medquest')) {
    function parse_date_medquest(?string $date): ?string
    {
        $val = trim((string) $date);
        if ($val === '' || $val === '0000-00-00' || strtoupper($val) === 'N/A') {
            return null;
        }
        if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $val, $m)) {
            $d = (int) $m[1];
            $mo = (int) $m[2];
            $y = (int) $m[3];
            return checkdate($mo, $d, $y) ? sprintf('%04d-%02d-%02d', $y, $mo, $d) : null;
        }
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $val, $m)) {
            return checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? $val : null;
        }
        $ts = strtotime($val);
        return $ts ? date('Y-m-d', $ts) : null;
    }
}

if (!function_exists('format_date_input_medquest')) {
    function format_date_input_medquest(?string $date, string $default = ''): string
    {
        $parsed = parse_date_medquest($date);
        if ($parsed === null) {
            return $default;
        }
        $ts = strtotime($parsed);
        return $ts ? date('d/m/Y', $ts) : $default;
    }
}

if (!function_exists('format_date_medquest')) {
    function format_date_medquest($date, $is_na = false): string
    {
        if ($is_na || empty($date) || $date === '0000-00-00') {
            return 'N/A';
        }
        $normalized = parse_date_medquest((string) $date) ?? (string) $date;
        $ts = strtotime($normalized);
        if (!$ts) {
            return 'N/A';
        }
        return strtoupper(date('d M Y', $ts));
    }
}

if (!function_exists('is_optional_date_na')) {
    function is_optional_date_na(?string $val): bool
    {
        return strtoupper(trim((string) $val)) === 'N/A';
    }
}

if (!function_exists('format_optional_date_input_medquest')) {
    function format_optional_date_input_medquest(?string $val): string
    {
        $raw = trim((string) $val);
        if ($raw === '' || strtoupper($raw) === 'N/A') {
            return '';
        }
        $lines = preg_split('/\r\n|\r|\n/', $raw) ?: [];
        $out = [];
        foreach ($lines as $line) {
            $t = trim($line);
            if ($t === '') {
                continue;
            }
            if (strtoupper($t) === 'N/A') {
                $out[] = 'N/A';
                continue;
            }
            $formatted = format_date_input_medquest($t, '');
            if ($formatted !== '') {
                $out[] = $formatted;
            }
        }
        return implode("\n", $out);
    }
}

if (!function_exists('format_optional_date_medquest')) {
    function format_optional_date_medquest(?string $val, string $emptyText = '-'): string
    {
        $raw = trim((string) $val);
        if ($raw === '') {
            return $emptyText;
        }
        if (strtoupper($raw) === 'N/A') {
            return 'N/A';
        }
        $lines = preg_split('/\r\n|\r|\n/', $raw) ?: [];
        $out = [];
        foreach ($lines as $line) {
            $t = trim($line);
            if ($t === '') {
                continue;
            }
            if (strtoupper($t) === 'N/A') {
                $out[] = 'N/A';
                continue;
            }
            $parsed = parse_date_medquest($t);
            $out[] = $parsed !== null ? format_date_medquest($parsed, false) : strtoupper($t);
        }
        return !empty($out) ? implode("\n", $out) : $emptyText;
    }
}

if (!function_exists('format_created_by_stamp')) {
    function format_created_by_stamp(string $kode_singkatan, ?string $date = null): string
    {
        $kode = strtoupper(trim($kode_singkatan));
        $normalized = $date ? (parse_date_medquest($date) ?? $date) : null;
        $ts = $normalized ? (strtotime($normalized) ?: time()) : time();
        return $kode . ', ' . strtoupper(date('d M Y', $ts));
    }
}

if (!function_exists('get_days_until_expiry')) {
    function get_days_until_expiry($expiry_date): int
    {
        $normalized = parse_date_medquest((string) $expiry_date);
        if ($normalized === null) {
            return 9999;
        }
        $today = new DateTime(date('Y-m-d'));
        $exp = new DateTime($normalized);
        $diff = $today->diff($exp);
        return (int) $diff->format('%r%a');
    }
}

if (!function_exists('get_deadline_schedule')) {
    function get_deadline_schedule($expiry_date, array $agreementRow = []): array
    {
        if (!empty($agreementRow['expiry_date_na'])) {
            return [];
        }
        $normalized = parse_date_medquest((string) $expiry_date);
        if ($normalized === null) {
            return [];
        }
        $milestones = DEADLINE_MILESTONES;
        $expTs = strtotime($normalized);
        if (!$expTs) {
            return [];
        }
        $todayStr = date('Y-m-d');
        $schedule = [];

        foreach ($milestones as $m) {
            $targetTs  = strtotime("-{$m} days", $expTs);
            $targetYmd = date('Y-m-d', $targetTs);
            $colSent   = "notif_h{$m}_sent_at";
            $isSent    = !empty($agreementRow[$colSent]);

            if ($targetYmd === $todayStr) {
                $state = 'today';
            } elseif ($targetYmd < $todayStr) {
                $state = 'passed';
            } else {
                $state = 'upcoming';
            }

            $schedule["H-{$m}"] = [
                'milestone' => $m,
                'code'      => "H-{$m}",
                'date_ymd'  => $targetYmd,
                'date_text' => strtoupper(date('d M Y', $targetTs)),
                'state'     => $state,
                'is_sent'   => $isSent,
                'sent_at'   => $agreementRow[$colSent] ?? null,
            ];
        }

        return $schedule;
    }
}

if (!function_exists('get_expiry_info')) {
    function get_expiry_info($expiry_date, $expiry_date_na = 0): array
    {
        if ($expiry_date_na || empty($expiry_date) || $expiry_date === '0000-00-00' || strtoupper((string) $expiry_date) === 'N/A') {
            return [
                'status'      => 'active',
                'row_class'   => 'row-active',
                'badge_class' => 'badge-active',
                'label'       => 'Permanent / No Expiry (N/A)',
                'short_label' => 'N/A (Active)',
                'next_stage'  => 'N/A',
                'days'        => 9999,
            ];
        }
        $days = get_days_until_expiry($expiry_date);

        if ($days < 0) {
            return [
                'status'      => 'expired',
                'row_class'   => 'row-expired',
                'badge_class' => 'badge-expired',
                'label'       => 'Expired (' . abs($days) . ' days ago)',
                'short_label' => 'EXPIRED (' . abs($days) . 'd ago)',
                'next_stage'  => 'Expired',
                'days'        => $days,
            ];
        } elseif ($days === 0) {
            return [
                'status'      => 'warning',
                'row_class'   => 'row-urgent row-h3',
                'badge_class' => 'badge-h3',
                'label'       => 'Expires Today! ⚠️',
                'short_label' => 'Expires Today ⚠️',
                'next_stage'  => 'Today',
                'days'        => 0,
            ];
        } elseif ($days <= 3) {
            return [
                'status'      => 'warning',
                'row_class'   => 'row-urgent row-h3',
                'badge_class' => 'badge-h3',
                'label'       => "Urgent: {$days} Days Left ⚠️",
                'short_label' => "{$days} Days Left ⚠️",
                'next_stage'  => '3 Days Left',
                'days'        => $days,
            ];
        } elseif ($days <= 7) {
            return [
                'status'      => 'warning',
                'row_class'   => 'row-warning',
                'badge_class' => 'badge-h7',
                'label'       => "Expiring Soon ({$days} Days Left)",
                'short_label' => "{$days} Days Left",
                'next_stage'  => '7 Days Left',
                'days'        => $days,
            ];
        } elseif ($days <= 14) {
            return [
                'status'      => 'warning',
                'row_class'   => 'row-warning',
                'badge_class' => 'badge-h14',
                'label'       => "{$days} Days Left",
                'short_label' => "{$days} Days Left",
                'next_stage'  => '14 Days Left',
                'days'        => $days,
            ];
        } elseif ($days <= 30) {
            return [
                'status'      => 'warning',
                'row_class'   => 'row-warning-soft',
                'badge_class' => 'badge-h30',
                'label'       => "{$days} Days Left",
                'short_label' => "{$days} Days Left",
                'next_stage'  => '30 Days Left',
                'days'        => $days,
            ];
        } elseif ($days <= 60) {
            return [
                'status'      => 'warning',
                'row_class'   => 'row-warning-soft',
                'badge_class' => 'badge-h60',
                'label'       => "{$days} Days Left",
                'short_label' => "{$days} Days Left",
                'next_stage'  => '60 Days Left',
                'days'        => $days,
            ];
        } elseif ($days <= 90) {
            return [
                'status'      => 'warning',
                'row_class'   => 'row-warning-soft',
                'badge_class' => 'badge-h90',
                'label'       => "{$days} Days Left",
                'short_label' => "{$days} Days Left",
                'next_stage'  => '90 Days Left',
                'days'        => $days,
            ];
        } else {
            return [
                'status'      => 'active',
                'row_class'   => 'row-active',
                'badge_class' => 'badge-active',
                'label'       => "Active ({$days} Days Left)",
                'short_label' => "Active ({$days} days)",
                'next_stage'  => 'On Track',
                'days'        => $days,
            ];
        }
    }
}

if (!function_exists('get_process_status_meta')) {
    function get_process_status_meta(?string $status): array
    {
        $st = strtoupper(trim((string) ($status ?: 'PENGAJUAN')));
        return match ($st) {
            'BERJALAN' => [
                'code'             => 'BERJALAN',
                'label'            => 'In Progress',
                'badge_class'      => 'badge-berjalan',
                'badge_bg'         => '#eff6ff',
                'badge_color'      => '#1d4ed8',
                'badge_border'     => '#bfdbfe',
                'icon'             => 'fas fa-spinner',
                'icon_static'      => 'fas fa-play-circle',
                'btn_class'        => 'btn-outline-primary',
                'btn_active_class' => 'btn-primary text-white fw-bold',
            ],
            'SELESAI' => [
                'code'             => 'SELESAI',
                'label'            => 'Completed',
                'badge_class'      => 'badge-selesai',
                'badge_bg'         => '#f0fdf4',
                'badge_color'      => '#15803d',
                'badge_border'     => '#bbf7d0',
                'icon'             => 'fas fa-check-circle',
                'icon_static'      => 'fas fa-check-circle',
                'btn_class'        => 'btn-outline-success',
                'btn_active_class' => 'btn-success text-white fw-bold',
            ],
            'CANCELED' => [
                'code'             => 'CANCELED',
                'label'            => 'Canceled',
                'badge_class'      => 'badge-canceled',
                'badge_bg'         => '#f5f3ff',
                'badge_color'      => '#6d28d9',
                'badge_border'     => '#ddd6fe',
                'icon'             => 'fas fa-ban',
                'icon_static'      => 'fas fa-ban',
                'btn_class'        => 'btn-outline-purple',
                'btn_active_class' => 'btn-purple text-white fw-bold',
            ],
            default => [
                'code'             => 'PENGAJUAN',
                'label'            => 'Submission',
                'badge_class'      => 'badge-pengajuan',
                'badge_bg'         => '#fffbeb',
                'badge_color'      => '#b45309',
                'badge_border'     => '#fde68a',
                'icon'             => 'fas fa-file-signature',
                'icon_static'      => 'fas fa-file-signature',
                'btn_class'        => 'btn-outline-warning text-dark',
                'btn_active_class' => 'btn-warning text-dark fw-bold',
            ],
        };
    }
}

if (!function_exists('parse_doc_number_sort_parts')) {
    function parse_doc_number_sort_parts(?string $docNumber): ?array
    {
        $raw = trim((string) $docNumber);
        if ($raw === '' || strtoupper($raw) === 'N/A') {
            return null;
        }
        if (preg_match('/^\s*(\d+)(?:[.-](\d+))?(?:[.-](\d+))?/', $raw, $m)) {
            return [
                (int) $m[1],
                isset($m[2]) ? (int) $m[2] : 0,
                isset($m[3]) ? (int) $m[3] : 0,
            ];
        }
        return null;
    }
}

if (!function_exists('build_drafting_sort_tuple')) {
    function build_drafting_sort_tuple(array $row, array $docMapById = [], bool $pendingAtTop = true): array
    {
        $docNo = trim((string) ($row['document_number'] ?? ''));
        $parts = parse_doc_number_sort_parts($docNo);
        $id    = (int) ($row['id'] ?? 0);

        if ($parts !== null) {
            return [0, $parts[0], $parts[1], $parts[2], 0, strtolower($docNo), $id];
        }

        $parentId = (int) ($row['parent_agreement_id'] ?? 0);
        if ($parentId > 0 && isset($docMapById[$parentId])) {
            $pParts = parse_doc_number_sort_parts((string) ($docMapById[$parentId]['document_number'] ?? ''));
            if ($pParts !== null) {
                return [0, $pParts[0], $pParts[1], $pParts[2], 1, '', $id];
            }
        }

        if ($docNo !== '' && strtoupper($docNo) !== 'N/A') {
            return [1, 0, 0, 0, 0, strtolower($docNo), $id];
        }

        return [$pendingAtTop ? -1 : 2, 0, 0, 0, 0, '', -$id];
    }
}

if (!function_exists('compare_drafting_review_rows')) {
    function compare_drafting_review_rows(array $a, array $b, array $docMapById = [], bool $pendingAtTop = true): int
    {
        $ka = build_drafting_sort_tuple($a, $docMapById, $pendingAtTop);
        $kb = build_drafting_sort_tuple($b, $docMapById, $pendingAtTop);
        return $ka <=> $kb;
    }
}

if (!function_exists('suggest_next_child_doc_number')) {
    function suggest_next_child_doc_number(string $parentDocNo, array $existingDocNumbers): string
    {
        $parentTrim = trim($parentDocNo);
        if ($parentTrim === '' || !preg_match('/^(\d+)(?:\.\d+)?(.*)$/', $parentTrim, $m)) {
            return $parentTrim;
        }

        $basePrefix = $m[1];
        $suffix     = $m[2];
        $baseInt    = (int) $basePrefix;
        $maxSub     = 0;

        foreach ($existingDocNumbers as $existing) {
            $exTrim = trim((string) $existing);
            if ($exTrim !== '' && preg_match('/^0*' . $baseInt . '\.(\d+)/', $exTrim, $subM)) {
                $subVal = (int) $subM[1];
                if ($subVal > $maxSub) {
                    $maxSub = $subVal;
                }
            }
        }

        return $basePrefix . '.' . ($maxSub + 1) . $suffix;
    }
}

if (!function_exists('get_medquest_companies')) {
    function get_medquest_companies(): array
    {
        return [
            'Medquest Jaya Global',
            'Medquest Mitra Global',
            'Medquest Mitra Indonesia',
        ];
    }
}
