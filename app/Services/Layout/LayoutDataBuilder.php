<?php

namespace App\Services\Layout;

use App\Models\Department;
use App\Models\DocumentType;
use App\Models\EmailNotification;
use App\Models\User;
use App\Services\Agreements\AgreementQuery;
use App\Services\Agreements\ExpiryCalculator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LayoutDataBuilder
{
    private AgreementQuery $agreementQuery;

    private ExpiryCalculator $expiry;

    public function __construct(?AgreementQuery $agreementQuery = null, ?ExpiryCalculator $expiry = null)
    {
        $this->agreementQuery = $agreementQuery ?? new AgreementQuery;
        $this->expiry = $expiry ?? new ExpiryCalculator;
    }

    public function forRequest(Request $request, User $user, string $currPage = ''): array
    {
        $currDept = strtoupper(trim((string) $request->query('dept', 'ALL')));
        $selectedProses = strtoupper(trim((string) $request->query('proses', 'ALL')));
        if (! in_array($selectedProses, ['ALL', 'PENGAJUAN', 'BERJALAN', 'SELESAI', 'CANCELED'], true)) {
            $selectedProses = 'ALL';
        }

        $userArray = [
            'id' => $user->id,
            'nama_lengkap' => $user->nama_lengkap,
            'kode_singkatan' => strtoupper((string) $user->kode_singkatan),
            'email' => $user->email,
            'departemen_default' => $user->departemen_default,
            'allowed_departments' => $user->allowed_departments,
            'role' => $user->role,
            'status' => $user->status,
        ];

        $alertHCount = 0;
        $totalNotifCount = 0;
        $sidebarDepts = [];
        $userDeptCounts = [];
        $userTotalDocs = 0;
        $userPengajuanDocs = 0;
        $userBerjalanDocs = 0;
        $userSelesaiDocs = 0;
        $pendingApprovalsCount = 0;

        $allowedDepts = $user->allowedDepartments();
        $privileged = $user->isPrivileged();
        $userCode = strtoupper(trim((string) $user->kode_singkatan));

        $docsQuery = DB::table('agreements as a')
            ->select('a.id', 'a.department', 'a.expiry_date', 'a.expiry_date_na', 'a.status_proses');
        $this->agreementQuery->visibleTo($docsQuery, $user, 'a');
        $allUserDocs = $docsQuery->get()->all();

        foreach ($allUserDocs as $doc) {
            $deptCode = strtoupper((string) ($doc->department ?? ''));
            $userDeptCounts[$deptCode] = ($userDeptCounts[$deptCode] ?? 0) + 1;
            $userTotalDocs++;

            $status = strtoupper(trim((string) ($doc->status_proses ?? '')));
            if ($status === 'BERJALAN') {
                $userBerjalanDocs++;
            } elseif ($status === 'SELESAI') {
                $userSelesaiDocs++;
            } elseif ($status !== 'CANCELED') {
                $userPengajuanDocs++;
            }

            if (empty($doc->expiry_date_na) && ! empty($doc->expiry_date)) {
                $days = $this->expiry->daysUntilExpiry($doc->expiry_date);
                if ($days >= 0 && $days <= 90) {
                    $alertHCount++;
                }
            }
        }

        if ($privileged) {
            $totalNotifCount = EmailNotification::count();
        } else {
            $accessibleIds = array_map(fn ($doc) => $doc->id, $allUserDocs);
            $totalNotifCount = EmailNotification::where(function ($q) use ($user, $userCode, $accessibleIds) {
                $q->where('user_id', $user->id)
                    ->orWhere('recipient_code', $userCode);
                if ($accessibleIds !== []) {
                    $q->orWhereIn('agreement_id', $accessibleIds);
                }
            })->count();
        }

        $allDepts = Department::orderBy('id', 'asc')->get()->map->toArray()->all();
        if ($privileged || in_array('ALL', $allowedDepts, true)) {
            $sidebarDepts = $allDepts;
        } else {
            $sidebarDepts = array_values(array_filter($allDepts, function ($dept) use ($allowedDepts, $userDeptCounts) {
                $code = strtoupper((string) ($dept['kode_dept'] ?? ''));

                return in_array($code, $allowedDepts, true) || ! empty($userDeptCounts[$code]);
            }));
        }

        if ($privileged) {
            $pendingApprovalsCount = User::where('status', 'pending')->count();
        }

        $pendingDraftingDocNoCount = 0;
        if ($privileged) {
            $pendingDraftingDocNoCount = DB::table('agreements')
                ->where('doc_type', DocumentType::DRAFTING_REVIEW)
                ->where(function ($q) {
                    $q->whereNull('document_number')->orWhereRaw("TRIM(document_number) = ''");
                })->count();
        }

        return [
            'currPage' => $currPage,
            'currDept' => $currDept,
            'user' => $userArray,
            'allowedDocTypes' => $user->allowedDocTypes(),
            'isDraftingReviewUser' => false,
            'pendingDraftingDocNoCount' => $pendingDraftingDocNoCount,
            'alertHCount' => $alertHCount,
            'totalNotifCount' => $totalNotifCount,
            'sidebarDepts' => $sidebarDepts,
            'userDeptCounts' => $userDeptCounts,
            'userTotalDocs' => $userTotalDocs,
            'userPengajuanDocs' => $userPengajuanDocs,
            'userBerjalanDocs' => $userBerjalanDocs,
            'userSelesaiDocs' => $userSelesaiDocs,
            'selectedProses' => $selectedProses,
            'pendingApprovalsCount' => $pendingApprovalsCount,
        ];
    }
}
