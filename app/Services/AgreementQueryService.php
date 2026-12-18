<?php

namespace App\Services;

use App\Models\Agreement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AgreementQueryService
{
    public function __construct(
        private AgreementAccessService $access,
        private DraftingReviewService $drafting
    ) {
    }

    public function extractRowDateYmd(array $row, string $field): ?string
    {
        return match ($field) {
            'effective_date' => !empty($row['effective_date_na'])
                ? null
                : parse_date_medquest((string) ($row['effective_date'] ?? '')),
            'created_at' => ($raw = trim((string) ($row['created_at'] ?? ''))) !== ''
                ? parse_date_medquest(substr($raw, 0, 10))
                : null,
            'tanggal_selesai' => parse_date_medquest((string) ($row['tanggal_selesai'] ?? '')),
            default => !empty($row['expiry_date_na'])
                ? null
                : parse_date_medquest((string) ($row['expiry_date'] ?? '')),
        };
    }

    public function rowMatchesDateRange(array $row, string $field, ?string $fromYmd, ?string $toYmd): bool
    {
        if ($fromYmd === null && $toYmd === null) {
            return true;
        }
        $val = $this->extractRowDateYmd($row, $field);
        if ($val === null) {
            return false;
        }
        if ($fromYmd !== null && $val < $fromYmd) {
            return false;
        }
        if ($toYmd !== null && $val > $toYmd) {
            return false;
        }
        return true;
    }

    public function resolveExportRowState(array $row, array $expInfo): string
    {
        $rowType   = strtoupper(trim((string) ($row['doc_type'] ?? 'COOPERATION')));
        $rowProses = strtoupper(trim((string) ($row['status_proses'] ?? 'PENGAJUAN')));
        if ($rowType === 'DRAFTING_REVIEW') {
            if ($rowProses === 'CANCELED') {
                return 'canceled';
            }
            if ($rowProses === 'SELESAI') {
                return 'approved';
            }
            if (($expInfo['status'] ?? '') === 'expired') {
                return 'expired';
            }
            if (($expInfo['status'] ?? '') === 'warning') {
                return 'warning';
            }
            return 'normal';
        }
        if (($expInfo['status'] ?? '') === 'expired') {
            return 'expired';
        }
        if (($expInfo['status'] ?? '') === 'warning') {
            return 'warning';
        }
        return 'approved';
    }

    public function sanitizeExportLabel(string $text): string
    {
        $clean = str_replace(["\xE2\x9A\xA0\xEF\xB8\x8F", "\xE2\x9A\xA0"], '', $text);
        return trim(preg_replace('/\s+/', ' ', $clean) ?? $clean);
    }

    public function queryFilteredAgreements(Request $request): array
    {
        $user            = current_user();
        $allowedDocTypes = get_allowed_doc_types($user);
        $selectedDept    = strtoupper(trim((string) $request->query('dept', 'ALL')));
        $selectedCompany = trim((string) $request->query('company', 'ALL'));
        if ($selectedCompany === '') {
            $selectedCompany = 'ALL';
        }
        $selectedStatus  = trim((string) $request->query('status', 'ALL'));
        $selectedDocType = strtoupper(trim((string) $request->query('doc_type', 'ALL')));
        if (is_drafting_review($user)) {
            $selectedDocType = 'DRAFTING_REVIEW';
        } elseif ($selectedDocType !== 'ALL' && !in_array($selectedDocType, $allowedDocTypes, true)) {
            $selectedDocType = 'ALL';
        }
        $selectedProses  = strtoupper(trim((string) $request->query('proses', 'ALL')));
        if (!in_array($selectedProses, ['ALL', 'PENGAJUAN', 'BERJALAN', 'SELESAI', 'CANCELED'], true)) {
            $selectedProses = 'ALL';
        }
        $pendingDocNoOnly = ($request->query('pending_docno') === '1');
        $selectedDateField = strtolower(trim((string) $request->query('date_field', 'expiry_date')));
        if (!in_array($selectedDateField, ['expiry_date', 'effective_date', 'created_at', 'tanggal_selesai'], true)) {
            $selectedDateField = 'expiry_date';
        }
        $dateFromYmd = parse_date_medquest((string) $request->query('date_from', ''));
        $dateToYmd   = parse_date_medquest((string) $request->query('date_to', ''));
        if ($dateFromYmd !== null && $dateToYmd !== null && $dateFromYmd > $dateToYmd) {
            [$dateFromYmd, $dateToYmd] = [$dateToYmd, $dateFromYmd];
        }
        $dateFrom = $dateFromYmd ? format_date_input_medquest($dateFromYmd) : '';
        $dateTo   = $dateToYmd ? format_date_input_medquest($dateToYmd) : '';

        $searchQuery  = trim((string) $request->query('q', ''));
        $selectedSort = trim((string) $request->query('sort', 'default'));
        if ($selectedSort === '') {
            $selectedSort = 'default';
        }

        $query = DB::table('agreements as a')
            ->leftJoin('users as u', 'a.created_by_user_id', '=', 'u.id')
            ->select('a.*', 'u.nama_lengkap as creator_name', 'u.email as creator_email');
        $this->access->applyScope($query, 'a');

        if ($selectedDept !== 'ALL' && $selectedDept !== '') {
            $query->where('a.department', $selectedDept);
        }

        if ($selectedCompany !== 'ALL' && $selectedCompany !== '') {
            $query->where('a.company_name', $selectedCompany);
        }

        if (in_array($selectedDocType, ['COOPERATION', 'COMPANY', 'PRINCIPAL', 'DRAFTING_REVIEW'], true)) {
            if ($selectedDocType === 'COOPERATION') {
                $query->where(function ($q) {
                    $q->where('a.doc_type', 'COOPERATION')
                      ->orWhereNull('a.doc_type');
                });
            } else {
                $query->where('a.doc_type', $selectedDocType);
            }
        }

        if ($pendingDocNoOnly) {
            $query->where('a.doc_type', 'DRAFTING_REVIEW')
                  ->where(function ($q) {
                      $q->whereNull('a.document_number')
                        ->orWhereRaw("TRIM(a.document_number) = ''");
                  });
        }

        if ($searchQuery !== '') {
            $like = '%' . $searchQuery . '%';
            $query->where(function ($q) use ($like) {
                $q->where('a.document_number', 'like', $like)
                  ->orWhere('a.customer', 'like', $like)
                  ->orWhere('a.product_description', 'like', $like)
                  ->orWhere('a.form_of_agreement', 'like', $like)
                  ->orWhere('a.document_title', 'like', $like)
                  ->orWhere('a.issued_by', 'like', $like)
                  ->orWhere('a.principal_name', 'like', $like)
                  ->orWhere('a.company_name', 'like', $like)
                  ->orWhere('a.serial_number', 'like', $like)
                  ->orWhere('a.created_by_log', 'like', $like)
                  ->orWhere('a.note', 'like', $like);
            });
        }

        match ($selectedSort) {
            'newest'         => $query->orderByDesc('a.id'),
            'oldest'         => $query->orderBy('a.id', 'asc'),
            'deadline_asc'   => $query->orderByRaw('CASE WHEN a.expiry_date IS NULL OR a.expiry_date_na = 1 THEN 1 ELSE 0 END ASC, a.expiry_date ASC, a.id DESC'),
            'deadline_desc'  => $query->orderByRaw('CASE WHEN a.expiry_date IS NULL OR a.expiry_date_na = 1 THEN 1 ELSE 0 END ASC, a.expiry_date DESC, a.id DESC'),
            'effective_asc'  => $query->orderByRaw('CASE WHEN a.effective_date IS NULL OR a.effective_date_na = 1 THEN 1 ELSE 0 END ASC, a.effective_date ASC, a.id DESC'),
            'effective_desc' => $query->orderByRaw('CASE WHEN a.effective_date IS NULL OR a.effective_date_na = 1 THEN 1 ELSE 0 END ASC, a.effective_date DESC, a.id DESC'),
            'completed_desc' => $query->orderByRaw('CASE WHEN a.tanggal_selesai IS NULL THEN 1 ELSE 0 END ASC, a.tanggal_selesai DESC, a.id DESC'),
            default          => $query->orderByRaw('COALESCE(a.no_urut_dokumen, a.id) ASC, a.id ASC'),
        };

        $rawRows = $query->get()->map(fn ($r) => (array) $r)->all();
        $fetchedRows = array_values(array_filter(
            $rawRows,
            fn (array $row) => $this->rowMatchesDateRange($row, $selectedDateField, $dateFromYmd, $dateToYmd)
        ));

        if ($selectedSort === 'default' && $selectedDocType === 'DRAFTING_REVIEW') {
            $drMeta = $this->drafting->getDraftingDocMapAndSuggestions();
            $docMapById = $drMeta['doc_map'];
            usort($fetchedRows, fn ($a, $b) => compare_drafting_review_rows($a, $b, $docMapById, true));
        }

        $countProsesAll = count($fetchedRows);
        $countPengajuan = 0;
        $countBerjalan  = 0;
        $countSelesai   = 0;
        $countCanceled  = 0;

        foreach ($fetchedRows as $row) {
            $stP = strtoupper(trim((string) ($row['status_proses'] ?? 'PENGAJUAN')));
            if ($stP === 'BERJALAN') {
                $countBerjalan++;
            } elseif ($stP === 'SELESAI') {
                $countSelesai++;
            } elseif ($stP === 'CANCELED') {
                $countCanceled++;
            } else {
                $countPengajuan++;
            }
        }

        $allMatchingAgreements = array_values(array_filter($fetchedRows, function (array $row) use ($selectedStatus, $selectedProses) {
            if ($selectedProses !== 'ALL') {
                $stP = strtoupper(trim((string) ($row['status_proses'] ?? 'PENGAJUAN')));
                if ($selectedProses === 'PENGAJUAN' && ($stP !== 'PENGAJUAN' && !empty($row['status_proses']))) {
                    return false;
                }
                if ($selectedProses === 'BERJALAN' && $stP !== 'BERJALAN') {
                    return false;
                }
                if ($selectedProses === 'SELESAI' && $stP !== 'SELESAI') {
                    return false;
                }
                if ($selectedProses === 'CANCELED' && $stP !== 'CANCELED') {
                    return false;
                }
            }

            if ($selectedStatus === 'ALL' || $selectedStatus === '') {
                return true;
            }
            $isNa = !empty($row['expiry_date_na']) || empty($row['expiry_date']);
            $days = $isNa ? 9999 : get_days_until_expiry($row['expiry_date']);

            return match ($selectedStatus) {
                'EXPIRED'      => !$isNa && $days < 0,
                'H90_60'       => !$isNa && $days >= 31 && $days <= 90,
                'H30_14'       => !$isNa && $days >= 8 && $days <= 30,
                'H7_3'         => !$isNa && $days >= 0 && $days <= 7,
                'DEADLINE_ALL' => !$isNa && $days >= 0 && $days <= 90,
                'ACTIVE'       => $isNa || $days > 90,
                default        => true,
            };
        }));

        $companyOptions = get_medquest_companies();
        if (Schema::hasColumn('agreements', 'company_name')) {
            $dbCompaniesQuery = Agreement::query()->whereNotNull('company_name')->where('company_name', '!=', '');
            $this->access->applyScope($dbCompaniesQuery);
            $dbCompanies = $dbCompaniesQuery->distinct()->orderBy('company_name')->pluck('company_name')->all();
            foreach ($dbCompanies as $cName) {
                $cTrim = trim((string) $cName);
                if ($cTrim !== '' && !in_array($cTrim, $companyOptions, true)) {
                    $companyOptions[] = $cTrim;
                }
            }
        }

        return compact(
            'selectedDept',
            'selectedCompany',
            'companyOptions',
            'selectedStatus',
            'selectedDocType',
            'selectedProses',
            'pendingDocNoOnly',
            'selectedDateField',
            'dateFrom',
            'dateTo',
            'dateFromYmd',
            'dateToYmd',
            'searchQuery',
            'selectedSort',
            'countProsesAll',
            'countPengajuan',
            'countBerjalan',
            'countSelesai',
            'countCanceled',
            'allMatchingAgreements'
        );
    }

    public function getUpcomingDeadlineItems(string $selectedDept = 'ALL', ?string $fromYmd = null, ?string $toYmd = null, string $selectedCompany = 'ALL'): array
    {
        $agrQuery = DB::table('agreements as a')
            ->leftJoin('users as u', 'a.created_by_user_id', '=', 'u.id')
            ->select('a.*', 'u.nama_lengkap', 'u.email as user_email');
        $this->access->applyScope($agrQuery, 'a');
        if ($selectedDept !== 'ALL' && $selectedDept !== '') {
            $agrQuery->where('a.department', $selectedDept);
        }
        if ($selectedCompany !== 'ALL' && $selectedCompany !== '') {
            $agrQuery->where('a.company_name', $selectedCompany);
        }
        $allUserAgreements = $agrQuery->get()->map(fn ($r) => (array) $r)->all();

        $upcomingH = [];
        foreach ($allUserAgreements as $item) {
            if (!empty($item['expiry_date_na']) || empty($item['expiry_date'])) {
                continue;
            }
            if (!$this->rowMatchesDateRange($item, 'expiry_date', $fromYmd, $toYmd)) {
                continue;
            }
            $sisa = get_days_until_expiry($item['expiry_date']);
            if ($sisa >= 0 && $sisa <= 90) {
                $item['sisa_hari'] = $sisa;
                $upcomingH[] = $item;
            }
        }
        usort($upcomingH, fn ($a, $b) => $a['sisa_hari'] <=> $b['sisa_hari']);

        return $upcomingH;
    }
}
