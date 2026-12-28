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
            return ['ok' => false, 'error' => 'Format berkas tidak didukung. Unggah berkas Excel (.xlsx) atau CSV (.csv).'];
        }

        $sheets = $this->reader->read($filePath, $originalName);
        if (empty($sheets)) {
            return ['ok' => false, 'error' => 'Data lembar kerja atau tabel tidak dapat dibaca dari berkas yang diunggah. Pastikan berkas .xlsx atau .csv valid.'];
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
        $defaultDept = strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', trim($defaultDept)) ?: '') ?: 'LAC';

        $allowedDocTypes = $user->creatableDocTypes();
        if ($docTypeMode !== 'AUTO' && ! in_array($docTypeMode, $allowedDocTypes, true)) {
            return ['ok' => false, 'error' => 'Akses ditolak. Anda tidak memiliki izin untuk mengimpor jenis dokumen ini.'];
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
                    'reason' => 'Jenis dokumen tidak diizinkan untuk akun ini.',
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
                'error' => 'Tidak ada baris dokumen yang terdeteksi. Unduh templat atau format ekspor dari website dan pastikan kolom header sesuai.',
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
