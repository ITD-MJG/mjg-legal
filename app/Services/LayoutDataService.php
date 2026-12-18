<?php

namespace App\Services;

use App\Models\Department;
use App\Models\EmailNotification;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class LayoutDataService
{
    public function forRequest($request = null, string $currPage = ''): array
    {
        $currDept = $request ? strtoupper(trim((string) $request->query('dept', 'ALL'))) : 'ALL';
        $selectedProses = $request ? strtoupper(trim((string) $request->query('proses', 'ALL'))) : 'ALL';
        if (!in_array($selectedProses, ['ALL', 'PENGAJUAN', 'BERJALAN', 'SELESAI', 'CANCELED'], true)) {
            $selectedProses = 'ALL';
        }
        $user = current_user();

        $alertHCount = 0;
        $totalNotifCount = 0;
        $sidebarDepts = [];
        $userDeptCounts = [];
        $userTotalDocs = 0;
        $userPengajuanDocs = 0;
        $userBerjalanDocs = 0;
        $userSelesaiDocs = 0;
        $userCanceledDocs = 0;
        $pendingApprovalsCount = 0;

        if (Auth::check() && $user) {
            $uId   = (int) $user['id'];
            $uCode = strtoupper($user['kode_singkatan']);
            $allowedDepts = get_user_allowed_departments($user);
            $access = app(AgreementAccessService::class);

            $allDocsQuery = \App\Models\Agreement::query();
            $access->applyScope($allDocsQuery);
            $cols = ['id', 'department', 'expiry_date', 'expiry_date_na'];
            if (\Illuminate\Support\Facades\Schema::hasColumn('agreements', 'status_proses')) {
                $cols[] = 'status_proses';
            }
            $allUserDocs = $allDocsQuery->get($cols);

            foreach ($allUserDocs as $doc) {
                $dCode = strtoupper((string) $doc->department);
                $userDeptCounts[$dCode] = ($userDeptCounts[$dCode] ?? 0) + 1;
                $userTotalDocs++;

                $stProses = strtoupper(trim((string) ($doc->status_proses ?? 'PENGAJUAN')));
                if ($stProses === 'BERJALAN') {
                    $userBerjalanDocs++;
                } elseif ($stProses === 'SELESAI') {
                    $userSelesaiDocs++;
                } elseif ($stProses === 'CANCELED') {
                    $userCanceledDocs++;
                } else {
                    $userPengajuanDocs++;
                }

                if (!$doc->expiry_date_na && !empty($doc->expiry_date)) {
                    $days = get_days_until_expiry($doc->expiry_date);
                    if ($days >= 0 && $days <= 90) {
                        $alertHCount++;
                    }
                }
            }

            if (is_superadmin()) {
                $totalNotifCount = EmailNotification::count();
            } else {
                $accessibleIds = $allUserDocs->pluck('id')->all();
                $totalNotifCount = EmailNotification::where(function ($q) use ($uId, $uCode, $accessibleIds) {
                    $q->where('user_id', $uId)
                      ->orWhere('recipient_code', $uCode);
                    if (!empty($accessibleIds)) {
                        $q->orWhereIn('agreement_id', $accessibleIds);
                    }
                })->count();
            }

            $allDepts = Department::orderBy('id', 'asc')->get()->map->toArray()->all();
            if (is_superadmin() || in_array('ALL', $allowedDepts, true)) {
                $sidebarDepts = $allDepts;
            } else {
                $sidebarDepts = array_values(array_filter($allDepts, function ($d) use ($allowedDepts, $userDeptCounts) {
                    $code = strtoupper((string) ($d['kode_dept'] ?? ''));
                    return in_array($code, $allowedDepts, true) || !empty($userDeptCounts[$code]);
                }));
            }

            if (is_superadmin()) {
                $pendingApprovalsCount = User::where('status', 'pending')->count();
            }
        }

        $allowedDocTypes = get_allowed_doc_types($user);
        $isDraftingReviewUser = is_drafting_review($user);
        $pendingDraftingDocNoCount = 0;
        if (Auth::check() && is_superadmin()) {
            $pendingDraftingDocNoCount = \App\Models\Agreement::where('doc_type', 'DRAFTING_REVIEW')
                ->where(function ($q) {
                    $q->whereNull('document_number')
                      ->orWhereRaw("TRIM(document_number) = ''");
                })->count();
        }

        return [
            'currPage'                  => $currPage,
            'currDept'                  => $currDept,
            'user'                      => $user,
            'allowedDocTypes'           => $allowedDocTypes,
            'isDraftingReviewUser'      => $isDraftingReviewUser,
            'pendingDraftingDocNoCount' => $pendingDraftingDocNoCount,
            'alertHCount'               => $alertHCount,
            'totalNotifCount'           => $totalNotifCount,
            'sidebarDepts'              => $sidebarDepts,
            'userDeptCounts'            => $userDeptCounts,
            'userTotalDocs'             => $userTotalDocs,
            'userPengajuanDocs'         => $userPengajuanDocs,
            'userBerjalanDocs'          => $userBerjalanDocs,
            'userSelesaiDocs'           => $userSelesaiDocs,
            'selectedProses'            => $selectedProses,
            'pendingApprovalsCount'     => $pendingApprovalsCount,
        ];
    }
}
