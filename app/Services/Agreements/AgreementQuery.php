<?php

namespace App\Services\Agreements;

use App\Enums\ExpiryBand;
use App\Models\Agreement;
use App\Models\Department;
use App\Models\DocumentType;
use App\Models\User;
use App\Services\DraftingReview\DraftingCatalog;
use App\Services\DraftingReview\DraftingSort;
use App\Support\PerPage;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AgreementQuery
{
    private const MEDQUEST_COMPANIES = [
        'Medquest Jaya Global',
        'Medquest Mitra Global',
        'Medquest Mitra Indonesia',
    ];

    private const DATE_FIELDS = ['expiry_date', 'effective_date', 'created_at', 'tanggal_selesai'];

    private const SORTS = [
        'default', 'newest', 'oldest', 'deadline_asc', 'deadline_desc',
        'effective_asc', 'effective_desc', 'completed_desc',
        'document_number', 'detail', 'department', 'status', 'created', 'effective', 'expiry',
    ];

    private DateFormatter $dates;

    private ExpiryCalculator $expiry;

    private DraftingCatalog $drafting;

    private AgreementPresenter $presenter;

    public function __construct(
        ?DateFormatter $dates = null,
        ?ExpiryCalculator $expiry = null,
        ?DraftingCatalog $drafting = null,
        ?AgreementPresenter $presenter = null
    ) {
        $this->dates = $dates ?? new DateFormatter;
        $this->expiry = $expiry ?? new ExpiryCalculator;
        $this->drafting = $drafting ?? new DraftingCatalog;
        $this->presenter = $presenter ?? new AgreementPresenter($this->dates, $this->expiry);
    }

    public function visibleTo(Builder $query, User $user, ?string $alias = null): Builder
    {
        $prefix = $alias !== null && $alias !== '' ? $alias.'.' : '';

        if ($user->checkPermissionTo('view-drafting-reviews')) {
            return $query;
        }

        return $query->where(function ($q) use ($prefix) {
            $q->where($prefix.'doc_type', '!=', DocumentType::DRAFTING_REVIEW)
                ->orWhereNull($prefix.'doc_type');
        });
    }

    public static function clampPerPage(int $perPage): int
    {
        return PerPage::normalize($perPage);
    }

    public function dashboard(Request $request, User $user, int $perPage = PerPage::DEFAULT): array
    {
        $perPage = self::clampPerPage($perPage);
        $filtered = $this->filter($request, $user);
        $matching = $filtered['allMatchingAgreements'];

        $stats = [
            'statTotal' => count($filtered['statRows']),
            'statSafe' => 0,
            'statDeadline' => 0,
            'statUrgent' => 0,
            'statExpired' => 0,
            'pctSafe' => 0,
            'pctDeadline' => 0,
            'pctUrgent' => 0,
            'pctExpired' => 0,
        ];

        foreach ($filtered['statRows'] as $row) {
            if (! empty($row['expiry_date_na']) || empty($row['expiry_date'])) {
                $stats['statSafe']++;

                continue;
            }
            $days = $this->expiry->daysUntilExpiry($row['expiry_date']);
            if ($days < 0) {
                $stats['statExpired']++;

                continue;
            }
            if ($days <= 30) {
                $stats['statUrgent']++;
            } elseif ($days <= 90) {
                $stats['statDeadline']++;
            } else {
                $stats['statSafe']++;
            }
        }

        foreach (['Safe', 'Deadline', 'Urgent', 'Expired'] as $name) {
            $stats['pct'.$name] = $stats['statTotal'] > 0 ? (int) round($stats['stat'.$name] / $stats['statTotal'] * 100) : 0;
        }

        $total = count($matching);

        $totalPages = $perPage === PerPage::ALL ? 1 : max(1, (int) ceil($total / $perPage));
        $currentPage = $perPage === PerPage::ALL ? 1 : max(1, (int) $request->query('p', 1));
        $currentPage = min($currentPage, $totalPages);
        $offset = $perPage === PerPage::ALL ? 0 : ($currentPage - 1) * $perPage;
        $pageRows = $perPage === PerPage::ALL ? $matching : array_slice($matching, $offset, $perPage);

        $canDrafting = in_array(DocumentType::DRAFTING_REVIEW, $user->allowedDocTypes(), true);
        $draftingMeta = $canDrafting
            ? $this->drafting->docMapAndSuggestions($pageRows)
            : ['doc_map' => [], 'suggestions' => []];
        $presented = $this->presenter->presentRows(
            $pageRows,
            $draftingMeta['doc_map'],
            $draftingMeta['suggestions'],
            (string) $user->kode_singkatan
        );

        $departments = Department::orderBy('id', 'asc')->get()->map->toArray()->all();

        return [
            'filters' => $this->filtersFrom($filtered),
            'counts' => [
                'countProsesAll' => $filtered['countProsesAll'],
                'countPengajuan' => $filtered['countPengajuan'],
                'countBerjalan' => $filtered['countBerjalan'],
                'countSelesai' => $filtered['countSelesai'],
                'countCanceled' => $filtered['countCanceled'],
            ],
            'stats' => $stats,
            'agreements' => $presented,
            'draftingParentMap' => $draftingMeta['doc_map'],
            'suggestedChildDocNos' => $draftingMeta['suggestions'],
            'departments' => $departments,
            'pagination' => [
                'currentPage' => $currentPage,
                'perPage' => $perPage,
                'totalPages' => $totalPages,
                'total' => $total,
            ],
        ];
    }

    public function filteredForExport(Request $request, User $user): array
    {
        $filtered = $this->filter($request, $user);

        return array_merge($filtered, [
            'filters' => $this->filtersFrom($filtered),
        ]);
    }

    public function upcomingDeadlineItems(
        User $user,
        string $dept = 'ALL',
        ?string $fromYmd = null,
        ?string $toYmd = null,
        string $company = 'ALL'
    ): array {
        $query = DB::table('agreements as a')
            ->leftJoin('users as u', 'a.created_by_user_id', '=', 'u.id')
            ->select('a.*', 'u.nama_lengkap as creator_name', 'u.email as creator_email');

        $this->visibleTo($query, $user, 'a');

        $dept = strtoupper(trim($dept));
        if ($dept !== '' && $dept !== 'ALL') {
            $query->where('a.department', $dept);
        }

        $company = trim($company);
        if ($company !== '' && strtoupper($company) !== 'ALL') {
            $query->where('a.company_name', $company);
        }

        $rows = Agreement::withIssuerNames(array_map(fn ($row) => (array) $row, $query->get()->all()));
        $items = [];

        foreach ($rows as $row) {
            if (! empty($row['expiry_date_na']) || empty($row['expiry_date'])) {
                continue;
            }
            if (! $this->rowMatchesDateRange($row, 'expiry_date', $fromYmd, $toYmd)) {
                continue;
            }
            $days = $this->expiry->daysUntilExpiry($row['expiry_date']);
            if ($days < 0 || $days > 90) {
                continue;
            }
            $row['sisa_hari'] = $days;
            $items[] = $row;
        }

        usort($items, fn ($a, $b) => $a['sisa_hari'] <=> $b['sisa_hari']);

        return $items;
    }

    private function filter(Request $request, User $user): array
    {
        $allowedDocTypes = $user->allowedDocTypes();

        $selectedDept = strtoupper(trim((string) $request->query('dept', 'ALL')));
        $selectedCompany = trim((string) $request->query('company', 'ALL'));
        if ($selectedCompany === '') {
            $selectedCompany = 'ALL';
        }
        $selectedStatus = strtolower(trim((string) $request->query('status', 'all')));
        if ($selectedStatus === '') {
            $selectedStatus = 'all';
        }
        $selectedDocType = strtoupper(trim((string) $request->query('doc_type', 'ALL')));
        if ($selectedDocType !== 'ALL' && ! in_array($selectedDocType, $allowedDocTypes, true)) {
            $selectedDocType = 'ALL';
        }
        $selectedProses = strtoupper(trim((string) $request->query('proses', 'ALL')));
        if (! in_array($selectedProses, ['ALL', 'PENGAJUAN', 'BERJALAN', 'SELESAI', 'CANCELED'], true)) {
            $selectedProses = 'ALL';
        }
        $pendingDocNoOnly = (string) $request->query('pending_docno', '') === '1';
        $selectedDateField = strtolower(trim((string) $request->query('date_field', 'expiry_date')));
        if (! in_array($selectedDateField, self::DATE_FIELDS, true)) {
            $selectedDateField = 'expiry_date';
        }

        $dateFromYmd = $this->dates->parse($request->query('date_from'));
        $dateToYmd = $this->dates->parse($request->query('date_to'));
        if ($dateFromYmd !== null && $dateToYmd !== null && $dateFromYmd > $dateToYmd) {
            [$dateFromYmd, $dateToYmd] = [$dateToYmd, $dateFromYmd];
        }
        $dateFrom = $dateFromYmd !== null ? $this->dates->formatInput($dateFromYmd) : '';
        $dateTo = $dateToYmd !== null ? $this->dates->formatInput($dateToYmd) : '';

        $searchQuery = trim((string) $request->query('q', ''));
        $selectedSort = trim((string) $request->query('sort', 'default'));
        if ($selectedSort === '' || ! in_array($selectedSort, self::SORTS, true)) {
            $selectedSort = 'default';
        }
        $selectedDirection = strtolower(trim((string) $request->query('dir', 'asc')));
        if (! in_array($selectedDirection, ['asc', 'desc'], true)) {
            $selectedDirection = 'asc';
        }

        $query = DB::table('agreements as a')
            ->leftJoin('users as u', 'a.created_by_user_id', '=', 'u.id')
            ->select('a.*', 'u.nama_lengkap as creator_name', 'u.email as creator_email');

        $this->visibleTo($query, $user, 'a');

        // "Semua dokumen" leaves drafting reviews to their own log.
        if ($request->boolean('exclude_drafting')) {
            $query->where(function ($q) {
                $q->where('a.doc_type', '!=', DocumentType::DRAFTING_REVIEW)->orWhereNull('a.doc_type');
            });
        }

        if ($selectedDept !== '' && $selectedDept !== 'ALL') {
            $query->where('a.department', $selectedDept);
        }
        if (strtoupper($selectedCompany) !== 'ALL') {
            $query->where('a.company_name', $selectedCompany);
        }
        if ($selectedDocType !== 'ALL') {
            if ($selectedDocType === DocumentType::COOPERATION) {
                $query->where(function ($q) {
                    $q->where('a.doc_type', DocumentType::COOPERATION)->orWhereNull('a.doc_type');
                });
            } else {
                $query->where('a.doc_type', $selectedDocType);
            }
        }
        if ($pendingDocNoOnly) {
            $query->where('a.doc_type', DocumentType::DRAFTING_REVIEW)
                ->where(function ($q) {
                    $q->whereNull('a.document_number')->orWhereRaw("TRIM(a.document_number) = ''");
                });
        }
        if ($searchQuery !== '') {
            $like = '%'.$searchQuery.'%';
            $query->where(function ($q) use ($like) {
                foreach ([
                    'document_number', 'customer', 'product_description', 'form_of_agreement',
                    'document_title', 'issued_by', 'principal_name', 'company_name',
                    'serial_number', 'created_by_log', 'note',
                ] as $column) {
                    $q->orWhere('a.'.$column, 'LIKE', $like);
                }
                // `issued_by` stores the creator's user id for app-created records.
                $q->orWhereIn('a.issued_by', User::query()->where('nama_lengkap', 'LIKE', $like)->selectRaw('CAST(id AS CHAR)'));
            });
        }

        $this->applySort($query, $selectedSort, $selectedDirection);

        $rows = Agreement::withIssuerNames(array_map(fn ($row) => (array) $row, $query->get()->all()));

        if ($dateFromYmd !== null || $dateToYmd !== null) {
            $rows = array_values(array_filter(
                $rows,
                fn ($row) => $this->rowMatchesDateRange($row, $selectedDateField, $dateFromYmd, $dateToYmd)
            ));
        }

        if ($selectedSort === 'default' && $selectedDocType === DocumentType::DRAFTING_REVIEW) {
            $docMap = $this->drafting->docMapAndSuggestions()['doc_map'];
            usort($rows, fn ($a, $b) => DraftingSort::compareRows($a, $b, $docMap, true));
        }

        $counts = [
            'countProsesAll' => count($rows),
            'countPengajuan' => 0,
            'countBerjalan' => 0,
            'countSelesai' => 0,
            'countCanceled' => 0,
        ];
        foreach ($rows as $row) {
            $status = strtoupper(trim((string) ($row['status_proses'] ?? '')));
            if ($status === 'BERJALAN') {
                $counts['countBerjalan']++;
            } elseif ($status === 'SELESAI') {
                $counts['countSelesai']++;
            } elseif ($status === 'CANCELED') {
                $counts['countCanceled']++;
            } else {
                $counts['countPengajuan']++;
            }
        }

        $band = ExpiryBand::tryFrom($selectedStatus) ?? ExpiryBand::ALL;
        // Expiry stats ignore the expiry filter so the cards keep their counts.
        $statRows = array_values(array_filter($rows, function ($row) use ($selectedProses) {
            $status = strtoupper(trim((string) ($row['status_proses'] ?? '')));
            if ($status === '') {
                $status = 'PENGAJUAN';
            }
            if ($selectedProses !== 'ALL') {
                if ($selectedProses === 'PENGAJUAN') {
                    if ($status !== 'PENGAJUAN') {
                        return false;
                    }
                } elseif ($status !== $selectedProses) {
                    return false;
                }
            }

            return true;
        }));

        $matching = array_values(array_filter($statRows, function ($row) use ($band) {
            $isNa = ! empty($row['expiry_date_na']) || empty($row['expiry_date']);
            $days = $isNa ? 9999 : $this->expiry->daysUntilExpiry($row['expiry_date']);

            return $band->matches($days, $isNa);
        }));

        $companyOptions = self::MEDQUEST_COMPANIES;
        $companyQuery = DB::table('agreements as a');
        $this->visibleTo($companyQuery, $user, 'a');
        $extraCompanies = $companyQuery
            ->whereNotNull('a.company_name')
            ->where('a.company_name', '!=', '')
            ->distinct()
            ->orderBy('a.company_name')
            ->pluck('a.company_name')
            ->all();
        foreach ($extraCompanies as $company) {
            if (! in_array($company, $companyOptions, true)) {
                $companyOptions[] = $company;
            }
        }

        return [
            'selectedDept' => $selectedDept,
            'selectedCompany' => $selectedCompany,
            'companyOptions' => $companyOptions,
            'selectedStatus' => $selectedStatus,
            'selectedDocType' => $selectedDocType,
            'selectedProses' => $selectedProses,
            'pendingDocNoOnly' => $pendingDocNoOnly,
            'selectedDateField' => $selectedDateField,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'dateFromYmd' => $dateFromYmd,
            'dateToYmd' => $dateToYmd,
            'searchQuery' => $searchQuery,
            'selectedSort' => $selectedSort,
            'selectedDirection' => $selectedDirection,
            'countProsesAll' => $counts['countProsesAll'],
            'countPengajuan' => $counts['countPengajuan'],
            'countBerjalan' => $counts['countBerjalan'],
            'countSelesai' => $counts['countSelesai'],
            'countCanceled' => $counts['countCanceled'],
            'allMatchingAgreements' => $matching,
            'statRows' => $statRows,
        ];
    }

    private function filtersFrom(array $filtered): array
    {
        return [
            'selectedDept' => $filtered['selectedDept'],
            'selectedCompany' => $filtered['selectedCompany'],
            'companyOptions' => $filtered['companyOptions'],
            'selectedStatus' => $filtered['selectedStatus'],
            'selectedDocType' => $filtered['selectedDocType'],
            'selectedProses' => $filtered['selectedProses'],
            'pendingDocNoOnly' => $filtered['pendingDocNoOnly'],
            'selectedDateField' => $filtered['selectedDateField'],
            'dateFrom' => $filtered['dateFrom'],
            'dateTo' => $filtered['dateTo'],
            'searchQuery' => $filtered['searchQuery'],
            'selectedSort' => $filtered['selectedSort'],
            'selectedDirection' => $filtered['selectedDirection'],
        ];
    }

    private function applySort(Builder $query, string $sort, string $direction = 'asc'): void
    {
        $dir = $direction === 'desc' ? 'DESC' : 'ASC';

        match ($sort) {
            'newest' => $query->orderByDesc('a.id'),
            'oldest' => $query->orderBy('a.id'),
            'deadline_asc' => $query
                ->orderByRaw('CASE WHEN a.expiry_date IS NULL OR a.expiry_date_na = 1 THEN 1 ELSE 0 END ASC')
                ->orderBy('a.expiry_date')
                ->orderByDesc('a.id'),
            'deadline_desc' => $query
                ->orderByRaw('CASE WHEN a.expiry_date IS NULL OR a.expiry_date_na = 1 THEN 1 ELSE 0 END ASC')
                ->orderByDesc('a.expiry_date')
                ->orderByDesc('a.id'),
            'effective_asc' => $query
                ->orderByRaw('CASE WHEN a.effective_date IS NULL OR a.effective_date_na = 1 THEN 1 ELSE 0 END ASC')
                ->orderBy('a.effective_date')
                ->orderByDesc('a.id'),
            'effective_desc' => $query
                ->orderByRaw('CASE WHEN a.effective_date IS NULL OR a.effective_date_na = 1 THEN 1 ELSE 0 END ASC')
                ->orderByDesc('a.effective_date')
                ->orderByDesc('a.id'),
            'completed_desc' => $query
                ->orderByRaw('CASE WHEN a.tanggal_selesai IS NULL THEN 1 ELSE 0 END ASC')
                ->orderByDesc('a.tanggal_selesai')
                ->orderByDesc('a.id'),
            'document_number' => $query
                ->orderByRaw("COALESCE(a.document_number, '') {$dir}")
                ->orderBy('a.id'),
            'detail' => $query
                ->orderByRaw("COALESCE(NULLIF(a.customer, ''), a.document_title, '') {$dir}")
                ->orderBy('a.id'),
            'department' => $query
                ->orderByRaw("COALESCE(a.department, '') {$dir}")
                ->orderBy('a.id'),
            'status' => $query
                ->orderByRaw("COALESCE(a.status_proses, '') {$dir}")
                ->orderBy('a.id'),
            'created' => $query
                ->orderBy('a.created_at', $direction === 'desc' ? 'desc' : 'asc')
                ->orderBy('a.id'),
            'effective' => $query
                ->orderByRaw('CASE WHEN a.effective_date IS NULL OR a.effective_date_na = 1 THEN 1 ELSE 0 END ASC')
                ->orderBy('a.effective_date', $direction === 'desc' ? 'desc' : 'asc')
                ->orderBy('a.id'),
            'expiry' => $query
                ->orderByRaw('CASE WHEN a.expiry_date IS NULL OR a.expiry_date_na = 1 THEN 1 ELSE 0 END ASC')
                ->orderBy('a.expiry_date', $direction === 'desc' ? 'desc' : 'asc')
                ->orderBy('a.id'),
            default => $query
                ->orderByRaw('COALESCE(a.no_urut_dokumen, a.id) ASC')
                ->orderBy('a.id'),
        };
    }

    private function rowMatchesDateRange(array $row, string $field, ?string $fromYmd, ?string $toYmd): bool
    {
        if ($fromYmd === null && $toYmd === null) {
            return true;
        }
        $value = $this->extractRowDateYmd($row, $field);
        if ($value === null) {
            return false;
        }
        if ($fromYmd !== null && $value < $fromYmd) {
            return false;
        }
        if ($toYmd !== null && $value > $toYmd) {
            return false;
        }

        return true;
    }

    private function extractRowDateYmd(array $row, string $field): ?string
    {
        if ($field === 'effective_date') {
            return ! empty($row['effective_date_na'])
                ? null
                : $this->dates->parse($row['effective_date'] ?? null);
        }
        if ($field === 'created_at') {
            $raw = trim((string) ($row['created_at'] ?? ''));

            return $raw === '' ? null : $this->dates->parse(substr($raw, 0, 10));
        }
        if ($field === 'tanggal_selesai') {
            return $this->dates->parse($row['tanggal_selesai'] ?? null);
        }

        return ! empty($row['expiry_date_na'])
            ? null
            : $this->dates->parse($row['expiry_date'] ?? null);
    }
}
