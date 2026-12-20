<?php

namespace App\Services\Import;

use App\Models\DocumentType;
use App\Models\User;
use App\Services\Agreements\AgreementQuery;
use Illuminate\Support\Facades\DB;

class ImportPreview
{
    public function __construct(
        private readonly WorkbookReader $reader,
        private readonly RowMapper $mapper,
        private readonly AgreementQuery $queries,
    ) {}

    public function create(
        User $user,
        string $filePath,
        string $originalName,
        string $docTypeMode = 'AUTO',
        string $defaultDept = 'LAC',
        string $statusMode = 'AUTO',
    ): array {
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION)) ?: strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        if (! in_array($ext, ['xlsx', 'csv'], true)) {
            return ['ok' => false, 'error' => 'Unsupported file format. Please upload an Excel (.xlsx) or CSV (.csv) file.'];
        }

        $sheets = $this->reader->read($filePath, $originalName);
        if (empty($sheets)) {
            return ['ok' => false, 'error' => 'Could not read any worksheet or table data from the uploaded file. Ensure it is a valid .xlsx or .csv file.'];
        }

        $docTypeMode = strtoupper(trim($docTypeMode));
        $activeDocTypeCodes = DocumentType::active()->orderBy('id')->pluck('code')->map(
            fn ($code) => strtoupper((string) $code)
        )->all();
        if ($docTypeMode !== 'AUTO' && ! in_array($docTypeMode, $activeDocTypeCodes, true)) {
            $docTypeMode = 'AUTO';
        }
        $statusMode = strtoupper(trim($statusMode));
        if (! in_array($statusMode, ['AUTO', 'PENGAJUAN', 'BERJALAN', 'SELESAI', 'CANCELED'], true)) {
            $statusMode = 'AUTO';
        }

        $privileged = $user->isPrivileged();
        $allowedDepts = $user->allowedDepartments();
        $defaultDept = strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', trim($defaultDept)) ?: '') ?: 'LAC';
        if (! $privileged && ! in_array('ALL', $allowedDepts, true) && ! in_array($defaultDept, $allowedDepts, true)) {
            $fallback = strtoupper((string) $user->departemen_default);
            $defaultDept = ($fallback !== '' && $fallback !== 'ALL' && in_array($fallback, $allowedDepts, true))
                ? $fallback
                : (($allowedDepts[0] ?? null) ?: 'LAC');
        }

        $allowedDocTypes = $user->allowedDocTypes();
        if ($docTypeMode !== 'AUTO' && ! in_array($docTypeMode, $allowedDocTypes, true)) {
            return ['ok' => false, 'error' => 'Access denied. You do not have permission to import this document type.'];
        }

        $uCode = strtoupper((string) $user->kode_singkatan);
        $mapped = $this->mapper->map($sheets, $docTypeMode, $defaultDept, $statusMode, ['fallbackCreatorCode' => $uCode]);
        $allowedRows = [];
        $skipped = $mapped['skipped'] ?? [];
        foreach ($mapped['rows'] as $mappedRow) {
            if (! in_array($mappedRow['doc_type'] ?? '', $allowedDocTypes, true)) {
                $skipped[] = [
                    'sheet' => $mappedRow['source_sheet'] ?? 'Sheet1',
                    'row' => $mappedRow['source_row'] ?? 0,
                    'reason' => 'Document type not permitted for this account.',
                ];

                continue;
            }
            $allowedRows[] = $mappedRow;
        }
        $mapped['rows'] = $allowedRows;
        $mapped['skipped'] = $skipped;
        if (empty($mapped['rows'])) {
            return [
                'ok' => false,
                'error' => 'No document rows were detected. Download a website template or export format and make sure header columns match.',
                'skipped' => $mapped['skipped'] ?? [],
            ];
        }

        $existingQuery = DB::table('agreements')->select('id', 'doc_type', 'department', 'document_number', 'document_title', 'customer');
        $this->queries->visibleTo($existingQuery, $user);
        $existingRows = $existingQuery->get();

        $dupByDocNo = [];
        $dupByTitle = [];
        foreach ($existingRows as $ex) {
            $exType = strtoupper(trim((string) ($ex->doc_type ?: 'COOPERATION')));
            $exDept = strtoupper(trim((string) ($ex->department ?: '')));
            $exNo = strtoupper(trim((string) ($ex->document_number ?: '')));
            $exTitle = strtoupper(trim((string) ($ex->document_title ?: $ex->customer ?: '')));
            if ($exNo !== '' && $exNo !== 'N/A') {
                $dupByDocNo[$exType.'|'.$exDept.'|'.$exNo] = (int) $ex->id;
            }
            if ($exTitle !== '') {
                $dupByTitle[$exType.'|'.$exDept.'|'.$exTitle] = (int) $ex->id;
            }
        }

        $rowsWithFlags = [];
        foreach ($mapped['rows'] as $row) {
            if (! $privileged && ! in_array('ALL', $allowedDepts, true) && ! in_array($row['department'], $allowedDepts, true)) {
                $row['department'] = $defaultDept;
            }
            $rKeyNo = $row['doc_type'].'|'.$row['department'].'|'.strtoupper(trim((string) $row['document_number']));
            $rTitleKey = $row['doc_type'].'|'.$row['department'].'|'.strtoupper(trim((string) ($row['document_title'] ?: $row['customer'])));
            $row['duplicate_id'] = $dupByDocNo[$rKeyNo] ?? ($dupByTitle[$rTitleKey] ?? null);
            $rowsWithFlags[] = $row;
        }

        return [
            'ok' => true,
            'error' => '',
            'filename' => $originalName,
            'rows' => $rowsWithFlags,
            'skipped' => $mapped['skipped'] ?? [],
            'summary' => $mapped['summary'] ?? [],
            'options' => [
                'doc_type_mode' => $docTypeMode,
                'default_dept' => $defaultDept,
                'status_mode' => $statusMode,
            ],
        ];
    }
}
