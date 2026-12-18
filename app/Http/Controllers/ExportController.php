<?php

namespace App\Http\Controllers;

use App\Services\AgreementQueryService;
use App\Services\ExportDatasetService;
use App\Services\XlsxExportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class ExportController extends Controller
{
    public function __construct(
        private AgreementQueryService $queries,
        private ExportDatasetService $datasets
    ) {
    }

    public function index(Request $request)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $datasetMode = strtolower(trim((string) $request->query('dataset', 'agreements')));
        if (!in_array($datasetMode, ['agreements', 'deadlines'], true)) {
            $datasetMode = 'agreements';
        }

        $filtered = $this->queries->queryFilteredAgreements($request);
        $deadlines = $datasetMode === 'deadlines'
            ? $this->queries->getUpcomingDeadlineItems(
                $filtered['selectedDept'],
                $filtered['dateFromYmd'],
                $filtered['dateToYmd'],
                $filtered['selectedCompany']
            )
            : [];

        $dataset = $this->datasets->buildExportDataset($datasetMode, $filtered['allMatchingAgreements'], $deadlines, $filtered);

        $logoPath = public_path('assets/img/logo_medquest.png');

        if (strtolower((string) $request->query('download', '')) === 'xlsx') {
            $xlsxBytes = XlsxExportService::generate(
                $dataset['sheet_title'],
                $dataset['title'],
                $dataset['subtitle'],
                $dataset['columns'],
                $dataset['rows'],
                $dataset['form_meta'] ?? [],
                $logoPath,
                $dataset['header_groups'] ?? []
            );

            return response($xlsxBytes, 200, [
                'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="' . $dataset['filename'] . '.xlsx"',
                'Cache-Control'       => 'no-store, no-cache, must-revalidate',
            ]);
        }

        return Inertia::render('Export/Index', [
            'datasetMode' => $datasetMode,
            'dataset' => $dataset,
            'filters' => [
                'selectedDept' => $filtered['selectedDept'] ?? 'ALL',
                'selectedCompany' => $filtered['selectedCompany'] ?? 'ALL',
                'selectedDocType' => $filtered['selectedDocType'] ?? 'ALL',
                'selectedProses' => $filtered['selectedProses'] ?? 'ALL',
                'selectedStatus' => $filtered['selectedStatus'] ?? 'ALL',
                'selectedDateField' => $filtered['selectedDateField'] ?? 'expiry_date',
                'dateFrom' => $filtered['dateFrom'] ?? '',
                'dateTo' => $filtered['dateTo'] ?? '',
                'searchQuery' => $filtered['searchQuery'] ?? '',
            ],
            'departments' => \App\Models\Department::orderBy('id', 'asc')->get()->map->toArray()->all(),
            'companyOptions' => get_medquest_companies(),
        ]);
    }
}
