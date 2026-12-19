<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Services\Agreements\AgreementQuery;
use App\Services\Export\AgreementReport;
use App\Services\Export\DeadlineReport;
use App\Services\Export\XlsxWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class ExportController extends Controller
{
    public function __construct(
        private readonly AgreementQuery $queries,
        private readonly AgreementReport $agreementReport,
        private readonly DeadlineReport $deadlineReport,
    ) {}

    public function index(Request $request): InertiaResponse|RedirectResponse|Response
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();
        $datasetMode = strtolower(trim((string) $request->query('dataset', 'agreements')));
        if (! in_array($datasetMode, ['agreements', 'deadlines'], true)) {
            $datasetMode = 'agreements';
        }

        $filtered = $this->queries->filteredForExport($request, $user);
        $flatFilters = (array) ($filtered['filters'] ?? []);
        $selectedDept = (string) ($flatFilters['selectedDept'] ?? $filtered['selectedDept'] ?? 'ALL');
        $selectedCompany = (string) ($flatFilters['selectedCompany'] ?? $filtered['selectedCompany'] ?? 'ALL');
        $selectedDocType = (string) ($flatFilters['selectedDocType'] ?? $filtered['selectedDocType'] ?? 'ALL');
        $selectedProses = (string) ($flatFilters['selectedProses'] ?? $filtered['selectedProses'] ?? 'ALL');
        $selectedStatus = (string) ($flatFilters['selectedStatus'] ?? $filtered['selectedStatus'] ?? 'ALL');
        $selectedDateField = (string) ($flatFilters['selectedDateField'] ?? $filtered['selectedDateField'] ?? 'expiry_date');
        $dateFrom = (string) ($flatFilters['dateFrom'] ?? $filtered['dateFrom'] ?? '');
        $dateTo = (string) ($flatFilters['dateTo'] ?? $filtered['dateTo'] ?? '');
        $searchQuery = (string) ($flatFilters['searchQuery'] ?? $filtered['searchQuery'] ?? '');

        if ($datasetMode === 'deadlines') {
            $deadlines = $this->queries->upcomingDeadlineItems(
                $user,
                $selectedDept,
                $filtered['dateFromYmd'] ?? null,
                $filtered['dateToYmd'] ?? null,
                $selectedCompany,
            );
            $dataset = $this->deadlineReport->build($deadlines, array_merge($filtered, $flatFilters));
        } else {
            $dataset = $this->agreementReport->build($filtered, $user);
        }

        if (strtolower((string) $request->query('download', '')) === 'xlsx') {
            $xlsxBytes = XlsxWriter::generate(
                $dataset['sheet_title'],
                $dataset['title'],
                $dataset['subtitle'],
                $dataset['columns'],
                $dataset['rows'],
                $dataset['form_meta'] ?? [],
                public_path('assets/img/logo_medquest.png'),
                $dataset['header_groups'] ?? []
            );

            return response($xlsxBytes, 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="'.$dataset['filename'].'.xlsx"',
                'Cache-Control' => 'no-store, no-cache, must-revalidate',
            ]);
        }

        return Inertia::render('Export/Index', [
            'datasetMode' => $datasetMode,
            'dataset' => $dataset,
            'filters' => [
                'selectedDept' => $selectedDept,
                'selectedCompany' => $selectedCompany,
                'selectedDocType' => $selectedDocType,
                'selectedProses' => $selectedProses,
                'selectedStatus' => $selectedStatus,
                'selectedDateField' => $selectedDateField,
                'dateFrom' => $dateFrom,
                'dateTo' => $dateTo,
                'searchQuery' => $searchQuery,
            ],
            'departments' => Department::orderBy('id', 'asc')->get()->map->toArray()->all(),
            'companyOptions' => ['Medquest Jaya Global', 'Medquest Mitra Global', 'Medquest Mitra Indonesia'],
        ]);
    }
}
