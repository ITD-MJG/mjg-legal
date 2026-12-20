<?php

namespace App\Services\Export;

use App\Models\Department;
use App\Models\DocumentType;
use App\Models\User;
use App\Services\Agreements\AgreementQuery;
use Illuminate\Http\Request;

class ExportPageBuilder
{
    public function __construct(
        private readonly AgreementQuery $queries,
        private readonly AgreementReport $agreementReport,
        private readonly DeadlineReport $deadlineReport,
    ) {}

    public function build(Request $request, User $user): array
    {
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

        $allowedDocTypes = $user->allowedDocTypes();
        $documentTypes = DocumentType::active()
            ->orderBy('id')
            ->get()
            ->filter(fn (DocumentType $type): bool => in_array($type->code, $allowedDocTypes, true))
            ->map(fn (DocumentType $type): array => [
                'code' => $type->code,
                'title' => $type->title,
            ])
            ->values()
            ->all();

        return [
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
            'documentTypes' => $documentTypes,
        ];
    }
}
