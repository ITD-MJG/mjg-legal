<?php

namespace App\Services;

class XlsxImportService
{
    public static function parseFile(
        string $filePath,
        string $originalName,
        string $docTypeMode = 'AUTO',
        string $defaultDept = 'LAC',
        string $statusMode = 'AUTO',
        string $fallbackCreatorCode = 'SYS'
    ): array {
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if ($ext === '') {
            $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        }

        if (!in_array($ext, ['xlsx', 'csv'], true)) {
            return [
                'ok'      => false,
                'error'   => 'Unsupported file format. Please upload an Excel (.xlsx) or CSV (.csv) file.',
                'rows'    => [],
                'summary' => [],
                'sheets'  => 0,
            ];
        }

        $sheets = $ext === 'csv'
            ? self::readCsvSheets($filePath)
            : self::readXlsxSheets($filePath);

        if (empty($sheets)) {
            return [
                'ok'      => false,
                'error'   => 'Could not read any worksheet or table data from the uploaded file. Ensure it is a valid .xlsx or .csv file.',
                'rows'    => [],
                'summary' => [],
                'sheets'  => 0,
            ];
        }

        $docTypeMode = strtoupper(trim($docTypeMode));
        if (!in_array($docTypeMode, ['AUTO', 'COOPERATION', 'COMPANY', 'PRINCIPAL', 'DRAFTING_REVIEW'], true)) {
            $docTypeMode = 'AUTO';
        }

        $defaultDept = strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', trim($defaultDept))) ?: 'LAC';

        $statusMode = strtoupper(trim($statusMode));
        if (!in_array($statusMode, ['AUTO', 'PENGAJUAN', 'BERJALAN', 'SELESAI', 'CANCELED'], true)) {
            $statusMode = 'AUTO';
        }

        $parsedRows = [];
        $skippedRows = [];

        foreach ($sheets as $sheet) {
            $rawRows = $sheet['rows'] ?? [];
            $sheetName = (string) ($sheet['name'] ?? 'Sheet1');
            if (count($rawRows) < 2) {
                continue;
            }

            $metaInfo = self::extractSheetMetadata($rawRows, $sheetName);
            $headerIdx = self::findHeaderRowIndex($rawRows);
            if ($headerIdx === null) {
                continue;
            }

            [$colMap, $dataStartIdx, $hasProductSubHeaders] = self::buildColumnMap($rawRows, $headerIdx);
            $excelDateStyles = $sheet['date_cells'] ?? [];

            for ($r = $dataStartIdx; $r < count($rawRows); $r++) {
                $rowCells = $rawRows[$r];
                if (self::isRowCompletelyEmpty($rowCells)) {
                    continue;
                }

                if (self::looksLikeLegendOrFooterRow($rowCells)) {
                    continue;
                }

                $rowData = self::mapRowToAgreement(
                    $rowCells,
                    $colMap,
                    $metaInfo,
                    $hasProductSubHeaders,
                    $docTypeMode,
                    $defaultDept,
                    $statusMode,
                    $fallbackCreatorCode,
                    $excelDateStyles[$r] ?? [],
                    $r + 1,
                    $sheetName
                );

                if ($rowData === null) {
                    $skippedRows[] = [
                        'sheet'  => $sheetName,
                        'row'    => $r + 1,
                        'reason' => 'No customer or document title found in row.',
                    ];
                    continue;
                }

                $parsedRows[] = $rowData;
            }
        }

        if (empty($parsedRows)) {
            return [
                'ok'      => false,
                'error'   => 'No document rows were detected. Download a website template or export format and make sure header columns match.',
                'rows'    => [],
                'skipped' => $skippedRows,
                'summary' => [],
                'sheets'  => count($sheets),
            ];
        }

        $summary = self::buildSummary($parsedRows, $skippedRows);

        return [
            'ok'      => true,
            'error'   => '',
            'rows'    => $parsedRows,
            'skipped' => $skippedRows,
            'summary' => $summary,
            'sheets'  => count($sheets),
        ];
    }

    public static function generateTemplateXlsx(string $templateType, string $userCode = 'SYS', ?string $logoPath = null): string
    {
        $type = strtoupper(trim($templateType));
        if (!in_array($type, ['ALL', 'COOPERATION', 'COMPANY', 'PRINCIPAL', 'DRAFTING_REVIEW'], true)) {
            $type = 'ALL';
        }

        $todayPlus10  = format_date_medquest(date('Y-m-d', strtotime('+10 days')));
        $todayMinus15 = format_date_medquest(date('Y-m-d', strtotime('-15 days')));
        $todayPlus300 = format_date_medquest(date('Y-m-d', strtotime('+300 days')));
        $effPast      = format_date_medquest(date('Y-m-d', strtotime('-65 days')));
        $stamp        = format_created_by_stamp($userCode ?: 'SYS', date('Y-m-d'));

        $formMeta = [
            'doc_no'         => 'MJG-IMP-' . $type . '-' . date('dmy'),
            'effective_date' => strtoupper(date('d M Y')),
            'revision_no'    => '01',
            'page_no'        => '1 of 1',
        ];

        if ($type === 'COOPERATION') {
            $headerGroups = [
                ['label' => 'Department / Division', 'colspan' => 1],
                ['label' => 'Document Number', 'colspan' => 1],
                ['label' => 'Customer', 'colspan' => 1],
                ['label' => 'Product', 'colspan' => 2],
                ['label' => 'Effective Date', 'colspan' => 1],
                ['label' => 'Expiry Date', 'colspan' => 1],
                ['label' => 'Status', 'colspan' => 1],
                ['label' => 'Note', 'colspan' => 1],
                ['label' => 'Created By', 'colspan' => 1],
                ['label' => 'No.', 'colspan' => 1],
            ];
            $columns = [
                ['label' => 'Department / Division', 'width' => 12],
                ['label' => 'Document Number', 'width' => 22],
                ['label' => 'Customer', 'width' => 24],
                ['label' => 'Description', 'width' => 24],
                ['label' => 'Serial Number', 'width' => 14],
                ['label' => 'Effective Date', 'width' => 14],
                ['label' => 'Expiry Date', 'width' => 14],
                ['label' => 'Status', 'width' => 14],
                ['label' => 'Note', 'width' => 26],
                ['label' => 'Created By', 'width' => 18],
                ['label' => 'No.', 'width' => 7],
            ];
            $rows = [
                [
                    'row_state' => 'warning',
                    'cells' => [
                        ['text' => 'MHO', 'center' => true, 'bold' => true],
                        ['text' => '015/PKS/RSCM-MJG/2026', 'center' => true],
                        ['text' => 'RSUPN Dr. Cipto Mangunkusumo'],
                        ['text' => 'Analyzer Kimia Klinik Cobas c311'],
                        ['text' => 'SN-MHO-31109', 'center' => true],
                        ['text' => $effPast, 'center' => true],
                        ['text' => $todayPlus10, 'center' => true],
                        ['text' => 'On Process', 'center' => true],
                        ['text' => 'Draft perpanjangan kontrak sedang dalam review.'],
                        ['text' => $stamp],
                        ['text' => '735', 'center' => true],
                    ],
                ],
                [
                    'row_state' => 'normal',
                    'cells' => [
                        ['text' => 'MBB', 'center' => true, 'bold' => true],
                        ['text' => 'N/A', 'center' => true],
                        ['text' => 'UDD PMI Kota Bandung'],
                        ['text' => 'Chemiluminescence Screening System'],
                        ['text' => 'N/A', 'center' => true],
                        ['text' => 'N/A', 'center' => true],
                        ['text' => $todayPlus300, 'center' => true],
                        ['text' => 'Submission', 'center' => true],
                        ['text' => 'Pengajuan kerjasama baru, menunggu tanda tangan.'],
                        ['text' => $stamp],
                        ['text' => '736', 'center' => true],
                    ],
                ],
            ];
            return XlsxExportService::generate(
                'Cooperation Template',
                'LOG OF COOPERATION AGREEMENT',
                'Template Import Cooperation Agreement (Status: Submission / On Process / Completed)',
                $columns,
                $rows,
                $formMeta,
                $logoPath,
                $headerGroups
            );
        }

        if ($type === 'COMPANY') {
            $columns = [
                ['label' => 'No.', 'width' => 7],
                ['label' => 'Dept', 'width' => 10],
                ['label' => 'Document Title', 'width' => 30],
                ['label' => 'Document No.', 'width' => 22],
                ['label' => 'Issued by', 'width' => 24],
                ['label' => 'Effective Date', 'width' => 14],
                ['label' => 'Expiry Date', 'width' => 14],
                ['label' => 'Status', 'width' => 14],
                ['label' => 'Note', 'width' => 28],
                ['label' => 'Created By', 'width' => 18],
            ];
            $rows = [
                [
                    'row_state' => 'expired',
                    'cells' => [
                        ['text' => '189', 'center' => true],
                        ['text' => 'LAC', 'center' => true, 'bold' => true],
                        ['text' => 'Sertifikat Cara Distribusi Alat Kesehatan (CDAKB)'],
                        ['text' => 'FK.01.05/VI/0419-e/2025', 'center' => true],
                        ['text' => 'Kementerian Kesehatan RI'],
                        ['text' => $effPast, 'center' => true],
                        ['text' => $todayMinus15, 'center' => true],
                        ['text' => 'Submission', 'center' => true],
                        ['text' => 'Pengajuan perpanjangan sertifikat di OSS-RBA.'],
                        ['text' => $stamp],
                    ],
                ],
                [
                    'row_state' => 'normal',
                    'cells' => [
                        ['text' => '190', 'center' => true],
                        ['text' => 'GA', 'center' => true, 'bold' => true],
                        ['text' => 'Izin Operasional & Domisili Kantor'],
                        ['text' => '412/SKDP-PTSP/2026', 'center' => true],
                        ['text' => 'DPMPTSP DKI Jakarta'],
                        ['text' => $effPast, 'center' => true],
                        ['text' => $todayPlus300, 'center' => true],
                        ['text' => 'On Process', 'center' => true],
                        ['text' => 'Verifikasi berkas domisili berjalan.'],
                        ['text' => $stamp],
                    ],
                ],
            ];
            return XlsxExportService::generate(
                'Company Doc Template',
                'ORIGINAL COMPANY DOCUMENT',
                'Template Import Original Company Document',
                $columns,
                $rows,
                $formMeta,
                $logoPath
            );
        }

        if ($type === 'PRINCIPAL') {
            $columns = [
                ['label' => 'No.', 'width' => 7],
                ['label' => 'Dept', 'width' => 10],
                ['label' => 'Document Title', 'width' => 28],
                ['label' => 'Document No.', 'width' => 20],
                ['label' => 'Issued by', 'width' => 22],
                ['label' => 'Principal', 'width' => 22],
                ['label' => 'Effective Date', 'width' => 14],
                ['label' => 'Expiry Date', 'width' => 14],
                ['label' => 'Status', 'width' => 14],
                ['label' => 'Note', 'width' => 26],
                ['label' => 'Created By', 'width' => 18],
            ];
            $rows = [
                [
                    'row_state' => 'warning',
                    'cells' => [
                        ['text' => '5', 'center' => true],
                        ['text' => 'RA', 'center' => true, 'bold' => true],
                        ['text' => 'Letter of Authorization (LoA) Blood Grouping'],
                        ['text' => 'LOA-DIAGAST-ID-2026', 'center' => true],
                        ['text' => 'Nanik Gunawan - Cedric Debonte'],
                        ['text' => 'Diagast SA France'],
                        ['text' => $effPast, 'center' => true],
                        ['text' => $todayPlus10, 'center' => true],
                        ['text' => 'On Process', 'center' => true],
                        ['text' => 'Menunggu LoA pembaruan bertanda tangan apostille.'],
                        ['text' => $stamp],
                    ],
                ],
            ];
            return XlsxExportService::generate(
                'Principal Doc Template',
                'LOG OF PRINCIPAL DOCUMENT',
                'Template Import Principal Document',
                $columns,
                $rows,
                $formMeta,
                $logoPath
            );
        }

        if ($type === 'DRAFTING_REVIEW') {
            $columns = [
                ['label' => 'Document Type', 'width' => 16],
                ['label' => 'Requested Date', 'width' => 14],
                ['label' => 'By Dept', 'width' => 10],
                ['label' => 'Company', 'width' => 22],
                ['label' => 'Customer', 'width' => 24],
                ['label' => 'Product', 'width' => 26],
                ['label' => 'Form of Agreement', 'width' => 16],
                ['label' => 'Document Number', 'width' => 24],
                ['label' => 'Sent to Applicant (1)', 'width' => 16],
                ['label' => 'Receiving Customer Review (1)', 'width' => 16],
                ['label' => 'Sent to Applicant (2)', 'width' => 16],
                ['label' => 'Receiving Customer Review (2)', 'width' => 16],
                ['label' => 'First Draft Approved', 'width' => 16],
                ['label' => 'Signed by MJG', 'width' => 16],
                ['label' => 'Sent to Applicant Final', 'width' => 16],
                ['label' => 'Original Document', 'width' => 16],
                ['label' => 'Expiry Date', 'width' => 14],
                ['label' => 'Status', 'width' => 14],
                ['label' => 'Note', 'width' => 24],
            ];
            $rows = [
                [
                    'row_state' => 'active',
                    'cells' => [
                        ['text' => 'DRAFTING_REVIEW', 'center' => true, 'bold' => true],
                        ['text' => $effPast, 'center' => true],
                        ['text' => 'GA', 'center' => true, 'bold' => true],
                        ['text' => 'Medquest Jaya Global'],
                        ['text' => 'MMG'],
                        ['text' => 'Perjanjian Sewa Gudang'],
                        ['text' => 'PKS', 'center' => true],
                        ['text' => '001.1/KKO.RN/GA/MJG/I/2026', 'bold' => true],
                        ['text' => $effPast, 'center' => true],
                        ['text' => $todayMinus15, 'center' => true],
                        ['text' => '', 'center' => true],
                        ['text' => '', 'center' => true],
                        ['text' => '', 'center' => true],
                        ['text' => '', 'center' => true],
                        ['text' => '', 'center' => true],
                        ['text' => '', 'center' => true],
                        ['text' => $todayPlus300, 'center' => true],
                        ['text' => 'BERJALAN', 'center' => true],
                        ['text' => 'Contoh status On Process'],
                    ],
                ],
                [
                    'row_state' => 'completed',
                    'cells' => [
                        ['text' => 'DRAFTING_REVIEW', 'center' => true, 'bold' => true],
                        ['text' => $effPast, 'center' => true],
                        ['text' => 'LAC', 'center' => true, 'bold' => true],
                        ['text' => 'Medquest Mitra Global'],
                        ['text' => 'RSUD Tugu Koja'],
                        ['text' => 'Addendum Kerjasama Distribusi'],
                        ['text' => 'Addendum', 'center' => true],
                        ['text' => '001.2/KKO.DM/LAC/MMG/I/2026', 'bold' => true],
                        ['text' => $effPast, 'center' => true],
                        ['text' => $todayMinus15, 'center' => true],
                        ['text' => $todayMinus15, 'center' => true],
                        ['text' => $todayMinus15, 'center' => true],
                        ['text' => $todayMinus15, 'center' => true],
                        ['text' => $todayMinus15, 'center' => true],
                        ['text' => $todayMinus15, 'center' => true],
                        ['text' => $todayMinus15, 'center' => true],
                        ['text' => $todayPlus300, 'center' => true],
                        ['text' => 'SELESAI', 'center' => true],
                        ['text' => 'Contoh status Completed'],
                    ],
                ],
            ];
            return XlsxExportService::generate(
                'Drafting Log Template',
                'LOG OF REQUESTED DRAFTING OR REVIEW',
                'Template Import Drafting / Review Log',
                $columns,
                $rows,
                $formMeta,
                $logoPath
            );
        }

        $columns = [
            ['label' => 'No.', 'width' => 6],
            ['label' => 'Document Type', 'width' => 15],
            ['label' => 'Department', 'width' => 10],
            ['label' => 'Document Number', 'width' => 20],
            ['label' => 'Document Title', 'width' => 26],
            ['label' => 'Customer', 'width' => 24],
            ['label' => 'Issued By', 'width' => 20],
            ['label' => 'Principal', 'width' => 20],
            ['label' => 'Product Description', 'width' => 24],
            ['label' => 'Serial Number', 'width' => 14],
            ['label' => 'Effective Date', 'width' => 14],
            ['label' => 'Expiry Date', 'width' => 14],
            ['label' => 'Status', 'width' => 14],
            ['label' => 'Note', 'width' => 26],
        ];
        $rows = [
            [
                'row_state' => 'warning',
                'cells' => [
                    ['text' => '735', 'center' => true],
                    ['text' => 'COOPERATION', 'center' => true, 'bold' => true],
                    ['text' => 'MHO', 'center' => true, 'bold' => true],
                    ['text' => '015/PKS/RSCM-MJG/2026', 'center' => true],
                    ['text' => ''],
                    ['text' => 'RSUPN Dr. Cipto Mangunkusumo'],
                    ['text' => ''],
                    ['text' => ''],
                    ['text' => 'Analyzer Kimia Klinik Cobas c311'],
                    ['text' => 'SN-MHO-31109', 'center' => true],
                    ['text' => $effPast, 'center' => true],
                    ['text' => $todayPlus10, 'center' => true],
                    ['text' => 'On Process', 'center' => true],
                    ['text' => 'Menunggu review addendum perpanjangan kontrak.'],
                ],
            ],
            [
                'row_state' => 'expired',
                'cells' => [
                    ['text' => '189', 'center' => true],
                    ['text' => 'COMPANY', 'center' => true, 'bold' => true],
                    ['text' => 'LAC', 'center' => true, 'bold' => true],
                    ['text' => 'FK.01.05/VI/0419-e/2025', 'center' => true],
                    ['text' => 'Sertifikat Cara Distribusi Alat Kesehatan (CDAKB)'],
                    ['text' => ''],
                    ['text' => 'Kementerian Kesehatan RI'],
                    ['text' => ''],
                    ['text' => ''],
                    ['text' => 'N/A', 'center' => true],
                    ['text' => $effPast, 'center' => true],
                    ['text' => $todayMinus15, 'center' => true],
                    ['text' => 'Submission', 'center' => true],
                    ['text' => 'Pengajuan perpanjangan sertifikat di OSS-RBA.'],
                ],
            ],
            [
                'row_state' => 'normal',
                'cells' => [
                    ['text' => '5', 'center' => true],
                    ['text' => 'PRINCIPAL', 'center' => true, 'bold' => true],
                    ['text' => 'RA', 'center' => true, 'bold' => true],
                    ['text' => 'CERT-CEPHEID-ID-2026', 'center' => true],
                    ['text' => 'Certificate of Distribution GeneXpert Systems'],
                    ['text' => ''],
                    ['text' => 'Nanik Gunawan - Nick Vavias'],
                    ['text' => 'Cepheid Europe SAS'],
                    ['text' => ''],
                    ['text' => 'N/A', 'center' => true],
                    ['text' => $effPast, 'center' => true],
                    ['text' => $todayPlus300, 'center' => true],
                    ['text' => 'On Process', 'center' => true],
                    ['text' => 'Perpanjangan wilayah distribusi Indonesia berjalan.'],
                ],
            ],
        ];

        return XlsxExportService::generate(
            'All Types Import Template',
            'MEDQUEST LEGAL DOCUMENTS IMPORT TEMPLATE',
            'Template Import Semua Tipe Dokumen (COOPERATION / COMPANY / PRINCIPAL)',
            $columns,
            $rows,
            $formMeta,
            $logoPath
        );
    }

    public static function parseFlexibleDate(?string $rawValue, bool $allowSerialNumber = true): array
    {
        $val = trim((string) $rawValue);
        $upper = strtoupper($val);
        if ($val === '' || $upper === 'N/A' || $upper === 'NA' || $val === '-' || $upper === '0000-00-00' || str_contains($upper, 'PERMANEN') || str_contains($upper, 'SEUMUR HIDUP')) {
            return ['ymd' => null, 'is_na' => true];
        }

        if ($allowSerialNumber && is_numeric($val)) {
            $num = (float) $val;
            if ($num >= 20000 && $num <= 90000) {
                $unix = (int) round(($num - 25569) * 86400);
                if ($unix > 0) {
                    return ['ymd' => gmdate('Y-m-d', $unix), 'is_na' => false];
                }
            }
        }

        $dmyDirect = parse_date_medquest($val);
        if ($dmyDirect !== null) {
            return ['ymd' => $dmyDirect, 'is_na' => false];
        }

        if (preg_match('/^(\d{1,2})[.\-\/](\d{1,2})[.\-\/](\d{4})$/', $val, $m)) {
            $d = (int) $m[1];
            $mo = (int) $m[2];
            $y = (int) $m[3];
            if (checkdate($mo, $d, $y)) {
                return ['ymd' => sprintf('%04d-%02d-%02d', $y, $mo, $d), 'is_na' => false];
            }
            if (checkdate($d, $mo, $y)) {
                return ['ymd' => sprintf('%04d-%02d-%02d', $y, $d, $mo), 'is_na' => false];
            }
        }

        if (preg_match('/^(\d{4})[.\-\/](\d{1,2})[.\-\/](\d{1,2})$/', $val, $m)) {
            $y = (int) $m[1];
            $mo = (int) $m[2];
            $d = (int) $m[3];
            if (checkdate($mo, $d, $y)) {
                return ['ymd' => sprintf('%04d-%02d-%02d', $y, $mo, $d), 'is_na' => false];
            }
        }

        $monthMap = [
            'JANUARI'   => 'January',
            'FEBRUARI'  => 'February',
            'MARET'     => 'March',
            'MEI'       => 'May',
            'JUNI'      => 'June',
            'JULI'      => 'July',
            'AGUSTUS'   => 'August',
            'AGT'       => 'Aug',
            'AGU'       => 'Aug',
            'OKTOBER'   => 'October',
            'OKT'       => 'Oct',
            'NOPEMBER'  => 'November',
            'NOP'       => 'Nov',
            'DESEMBER'  => 'December',
            'DES'       => 'Dec',
        ];
        $translated = preg_replace_callback('/\b([A-Za-z]+)\b/', function ($m) use ($monthMap) {
            $k = strtoupper($m[1]);
            return $monthMap[$k] ?? $m[1];
        }, $val);
        $ts = strtotime($translated ?: $val);
        if ($ts !== false) {
            $y = (int) date('Y', $ts);
            if ($y >= 1990 && $y <= 2100) {
                return ['ymd' => date('Y-m-d', $ts), 'is_na' => false];
            }
        }

        return ['ymd' => null, 'is_na' => false, 'invalid_raw' => $val];
    }

    protected static function readCsvSheets(string $filePath): array
    {
        $raw = @file_get_contents($filePath);
        if (!is_string($raw) || trim($raw) === '') {
            return [];
        }
        $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw) ?? $raw;
        $lines = preg_split('/\r\n|\n|\r/', $raw) ?: [];
        $firstNonEmpty = '';
        foreach ($lines as $ln) {
            if (trim($ln) !== '') {
                $firstNonEmpty = $ln;
                break;
            }
        }
        if ($firstNonEmpty === '') {
            return [];
        }
        $delimiter = ',';
        $semiCount = substr_count($firstNonEmpty, ';');
        $commaCount = substr_count($firstNonEmpty, ',');
        $tabCount = substr_count($firstNonEmpty, "\t");
        if ($tabCount > $commaCount && $tabCount >= $semiCount) {
            $delimiter = "\t";
        } elseif ($semiCount > $commaCount) {
            $delimiter = ';';
        }

        $rows = [];
        $handle = @fopen($filePath, 'r');
        if ($handle !== false) {
            $bom = fread($handle, 3);
            if ($bom !== "\xEF\xBB\xBF") {
                rewind($handle);
            }
            while (($data = fgetcsv($handle, 0, $delimiter)) !== false) {
                $rows[] = array_map(fn ($v) => trim((string) ($v ?? '')), $data);
            }
            fclose($handle);
        }

        return !empty($rows) ? [['name' => 'CSV', 'rows' => $rows, 'date_cells' => []]] : [];
    }

    protected static function readXlsxSheets(string $filePath): array
    {
        $entries = self::extractZipEntries($filePath);
        if (empty($entries)) {
            return [];
        }

        $sharedStrings = isset($entries['xl/sharedStrings.xml'])
            ? self::parseSharedStrings($entries['xl/sharedStrings.xml'])
            : [];

        $dateStyleIds = isset($entries['xl/styles.xml'])
            ? self::parseDateStyleIndices($entries['xl/styles.xml'])
            : [];

        $sheetTargets = self::resolveWorkbookSheets($entries);
        if (empty($sheetTargets)) {
            foreach ($entries as $path => $xml) {
                if (preg_match('#^xl/worksheets/sheet\d+\.xml$#i', $path)) {
                    $sheetTargets[] = ['name' => basename($path, '.xml'), 'path' => $path];
                }
            }
        }

        $sheets = [];
        foreach ($sheetTargets as $target) {
            $xmlStr = $entries[$target['path']] ?? null;
            if (!is_string($xmlStr) || $xmlStr === '') {
                continue;
            }
            $parsed = self::parseWorksheetXml($xmlStr, $sharedStrings, $dateStyleIds);
            if (!empty($parsed['rows'])) {
                $sheets[] = [
                    'name'       => $target['name'],
                    'rows'       => $parsed['rows'],
                    'date_cells' => $parsed['date_cells'],
                ];
            }
        }

        return $sheets;
    }

    protected static function extractZipEntries(string $filePath): array
    {
        $entries = [];
        if (class_exists(\ZipArchive::class)) {
            $zip = new \ZipArchive();
            if ($zip->open($filePath) === true) {
                for ($i = 0; $i < $zip->numFiles; $i++) {
                    $name = str_replace('\\', '/', (string) $zip->getNameIndex($i));
                    $content = $zip->getFromIndex($i);
                    if (is_string($content)) {
                        $entries[$name] = $content;
                    }
                }
                $zip->close();
                return $entries;
            }
        }

        $raw = @file_get_contents($filePath);
        if (!is_string($raw) || strlen($raw) < 22) {
            return [];
        }

        $eocdPos = strrpos($raw, "\x50\x4b\x05\x06");
        if ($eocdPos === false) {
            return [];
        }
        $eocd = @unpack('Vsig/vdisk/vcdDisk/vcdEntries/vtotalEntries/VcdSize/VcdOffset/vcommentLen', substr($raw, $eocdPos, 22));
        if (!is_array($eocd)) {
            return [];
        }

        $pos = (int) $eocd['cdOffset'];
        $total = (int) $eocd['totalEntries'];
        for ($i = 0; $i < $total; $i++) {
            if ($pos + 46 > strlen($raw) || substr($raw, $pos, 4) !== "\x50\x4b\x01\x02") {
                break;
            }
            $hdr = @unpack('Vsig/vverMade/vverNeed/vflag/vmethod/vmtime/vmdate/Vcrc/VcompSize/VuncompSize/vnameLen/vextraLen/vcommentLen/vdisk/vintAttr/VextAttr/VlocalOffset', substr($raw, $pos, 46));
            if (!is_array($hdr)) {
                break;
            }
            $name = str_replace('\\', '/', substr($raw, $pos + 46, (int) $hdr['nameLen']));
            $pos += 46 + (int) $hdr['nameLen'] + (int) $hdr['extraLen'] + (int) $hdr['commentLen'];

            $loc = (int) $hdr['localOffset'];
            if ($loc + 30 > strlen($raw) || substr($raw, $loc, 4) !== "\x50\x4b\x03\x04") {
                continue;
            }
            $lh = @unpack('Vsig/vver/vflag/vmethod/vmtime/vmdate/Vcrc/VcompSize/VuncompSize/vnameLen/vextraLen', substr($raw, $loc, 30));
            if (!is_array($lh)) {
                continue;
            }
            $dataStart = $loc + 30 + (int) $lh['nameLen'] + (int) $lh['extraLen'];
            $compSize = (int) $hdr['compSize'];
            if ($dataStart + $compSize > strlen($raw)) {
                continue;
            }
            $payload = substr($raw, $dataStart, $compSize);
            $method = (int) $hdr['method'];
            if ($method === 8 && function_exists('gzinflate')) {
                $decoded = @gzinflate($payload);
                if (is_string($decoded)) {
                    $entries[$name] = $decoded;
                }
            } elseif ($method === 0) {
                $entries[$name] = $payload;
            }
        }

        return $entries;
    }

    protected static function parseSharedStrings(string $xmlStr): array
    {
        $strings = [];
        $sx = @simplexml_load_string($xmlStr, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        if ($sx === false) {
            return [];
        }
        $sx->registerXPathNamespace('s', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        $items = $sx->xpath('//s:si') ?: $sx->si ?? [];
        foreach ($items as $si) {
            $dom = dom_import_simplexml($si);
            if ($dom === null) {
                $strings[] = '';
                continue;
            }
            $text = '';
            $tNodes = $dom->getElementsByTagName('t');
            foreach ($tNodes as $tNode) {
                $text .= $tNode->textContent;
            }
            $strings[] = $text;
        }
        return $strings;
    }

    protected static function parseDateStyleIndices(string $xmlStr): array
    {
        $dateIds = [];
        $sx = @simplexml_load_string($xmlStr, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        if ($sx === false) {
            return [];
        }

        $customDateNumFmts = [];
        $sx->registerXPathNamespace('s', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        foreach ($sx->xpath('//s:numFmts/s:numFmt') ?: [] as $nf) {
            $id = (int) ($nf['numFmtId'] ?? 0);
            $code = strtolower((string) ($nf['formatCode'] ?? ''));
            $stripped = preg_replace('/\[[^\]]*\]|"[^"]*"/', '', $code) ?? $code;
            if ($id >= 164 && preg_match('/[ymd]/', $stripped) && !str_contains($stripped, '@')) {
                $customDateNumFmts[$id] = true;
            }
        }

        $builtInDateIds = [14, 15, 16, 17, 18, 19, 20, 21, 22, 45, 46, 47];
        $idx = 0;
        foreach ($sx->xpath('//s:cellXfs/s:xf') ?: [] as $xf) {
            $nfId = (int) ($xf['numFmtId'] ?? 0);
            if (in_array($nfId, $builtInDateIds, true) || isset($customDateNumFmts[$nfId])) {
                $dateIds[$idx] = true;
            }
            $idx++;
        }

        return $dateIds;
    }

    protected static function resolveWorkbookSheets(array $entries): array
    {
        if (!isset($entries['xl/workbook.xml'])) {
            return [];
        }

        $relTargets = [];
        if (isset($entries['xl/_rels/workbook.xml.rels'])) {
            $rx = @simplexml_load_string($entries['xl/_rels/workbook.xml.rels'], 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
            if ($rx !== false) {
                foreach ($rx->children() as $rel) {
                    $id = (string) ($rel['Id'] ?? '');
                    $target = ltrim(str_replace('\\', '/', (string) ($rel['Target'] ?? '')), '/');
                    if ($target !== '' && !str_starts_with($target, 'xl/')) {
                        $target = 'xl/' . $target;
                    }
                    if ($id !== '' && $target !== '') {
                        $relTargets[$id] = $target;
                    }
                }
            }
        }

        $wb = @simplexml_load_string($entries['xl/workbook.xml'], 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        if ($wb === false) {
            return [];
        }

        $sheets = [];
        $wb->registerXPathNamespace('s', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        $wb->registerXPathNamespace('r', 'http://schemas.openxmlformats.org/officeDocument/2006/relationships');
        $sheetNodes = $wb->xpath('//s:sheets/s:sheet') ?: [];
        $fallbackIdx = 1;

        foreach ($sheetNodes as $sn) {
            $name = (string) ($sn['name'] ?? ('Sheet' . $fallbackIdx));
            $rAttrs = $sn->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
            $rid = (string) ($rAttrs['id'] ?? $sn['id'] ?? '');
            $path = $relTargets[$rid] ?? ('xl/worksheets/sheet' . $fallbackIdx . '.xml');
            $sheets[] = ['name' => $name, 'path' => $path];
            $fallbackIdx++;
        }

        return $sheets;
    }

    protected static function parseWorksheetXml(string $xmlStr, array $sharedStrings, array $dateStyleIds): array
    {
        $sx = @simplexml_load_string($xmlStr, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        if ($sx === false) {
            return ['rows' => [], 'date_cells' => []];
        }
        $sx->registerXPathNamespace('s', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        $rowNodes = $sx->xpath('//s:sheetData/s:row') ?: [];

        $grid = [];
        $dateCells = [];
        $maxCol = 0;

        foreach ($rowNodes as $rIdx => $rowNode) {
            $excelRowNum = (int) ($rowNode['r'] ?? ($rIdx + 1));
            $rowZeroIdx = max(0, $excelRowNum - 1);
            $cells = $rowNode->c ?? [];
            $seqCol = 0;

            foreach ($cells as $cell) {
                $ref = (string) ($cell['r'] ?? '');
                $colIdx = $ref !== '' ? self::colIndexFromCellRef($ref) : $seqCol;
                $seqCol = $colIdx + 1;
                if ($colIdx > $maxCol) {
                    $maxCol = $colIdx;
                }

                $type = (string) ($cell['t'] ?? '');
                $styleIdx = (int) ($cell['s'] ?? -1);
                $val = '';

                if ($type === 's') {
                    $sIdx = (int) ($cell->v ?? -1);
                    $val = $sharedStrings[$sIdx] ?? '';
                } elseif ($type === 'inlineStr') {
                    $dom = dom_import_simplexml($cell);
                    if ($dom !== null) {
                        foreach ($dom->getElementsByTagName('t') as $tNode) {
                            $val .= $tNode->textContent;
                        }
                    }
                } elseif ($type === 'b') {
                    $val = ((string) ($cell->v ?? '0')) === '1' ? 'TRUE' : 'FALSE';
                } else {
                    $val = (string) ($cell->v ?? '');
                    if ($val !== '' && isset($dateStyleIds[$styleIdx]) && is_numeric($val)) {
                        $dateCells[$rowZeroIdx][$colIdx] = true;
                    }
                }

                $grid[$rowZeroIdx][$colIdx] = trim($val);
            }
        }

        if (empty($grid)) {
            return ['rows' => [], 'date_cells' => []];
        }

        $maxRow = max(array_keys($grid));
        $normalized = [];
        for ($r = 0; $r <= $maxRow; $r++) {
            $rowArr = [];
            for ($c = 0; $c <= $maxCol; $c++) {
                $rowArr[$c] = $grid[$r][$c] ?? '';
            }
            $normalized[$r] = $rowArr;
        }

        return ['rows' => $normalized, 'date_cells' => $dateCells];
    }

    protected static function colIndexFromCellRef(string $ref): int
    {
        $letters = preg_replace('/[^A-Za-z]/', '', $ref) ?? '';
        $letters = strtoupper($letters);
        $index = 0;
        for ($i = 0; $i < strlen($letters); $i++) {
            $index = $index * 26 + (ord($letters[$i]) - 64);
        }
        return max(0, $index - 1);
    }

    protected static function extractSheetMetadata(array $rawRows, string $sheetName): array
    {
        $titleHint = '';
        $docTypeHint = '';
        $deptHint = '';

        $upperSheet = strtoupper($sheetName);
        if (str_contains($upperSheet, 'PRINCIPAL')) {
            $docTypeHint = 'PRINCIPAL';
        } elseif (str_contains($upperSheet, 'COMPANY')) {
            $docTypeHint = 'COMPANY';
        } elseif (str_contains($upperSheet, 'COOP')) {
            $docTypeHint = 'COOPERATION';
        }

        for ($r = 0; $r < min(10, count($rawRows)); $r++) {
            $joined = strtoupper(implode(' | ', array_filter($rawRows[$r], fn ($v) => trim((string) $v) !== '')));
            if ($joined === '') {
                continue;
            }
            if (str_contains($joined, 'LOG OF PRINCIPAL DOCUMENT') || str_contains($joined, 'PRINCIPAL DOCUMENT')) {
                $docTypeHint = 'PRINCIPAL';
                $titleHint = $joined;
            } elseif (str_contains($joined, 'ORIGINAL COMPANY DOCUMENT')) {
                $docTypeHint = 'COMPANY';
                $titleHint = $joined;
            } elseif (str_contains($joined, 'LOG OF COOPERATION AGREEMENT') || str_contains($joined, 'COOPERATION AGREEMENT')) {
                $docTypeHint = 'COOPERATION';
                $titleHint = $joined;
            }
            if (preg_match('/TYPE:\s*(COOPERATION|COMPANY|PRINCIPAL)/i', $joined, $m)) {
                $docTypeHint = strtoupper($m[1]);
            }
            if (preg_match('/DEPT:\s*([A-Z0-9_-]+)/i', $joined, $m)) {
                $d = strtoupper($m[1]);
                if ($d !== 'ALL') {
                    $deptHint = $d;
                }
            }
        }

        return [
            'sheet_name'   => $sheetName,
            'doc_type'     => $docTypeHint,
            'dept'         => $deptHint,
            'title_hint'   => $titleHint,
        ];
    }

    protected static function normalizeHeaderLabel(string $label): string
    {
        $s = strtolower(trim($label));
        $s = str_replace(["\r\n", "\r", "\n"], ' ', $s);
        $s = preg_replace('/[^a-z0-9]+/', ' ', $s) ?? $s;
        return trim($s);
    }

    protected static function identifyColumnKey(string $label): ?string
    {
        $n = self::normalizeHeaderLabel($label);
        if ($n === '') {
            return null;
        }

        if (in_array($n, ['no', 'no urut', 'seq no', 'seq', 'nomor urut', 'number'], true)) {
            return 'no';
        }
        if (in_array($n, ['document type', 'doc type', 'tipe dokumen', 'jenis dokumen', 'type', 'tipe'], true)) {
            return 'doc_type';
        }
        if (in_array($n, ['dept', 'department', 'department division', 'division', 'divisi', 'departemen', 'by dept', 'requested by dept'], true)) {
            return 'department';
        }
        if (in_array($n, ['company', 'company name', 'perusahaan', 'nama perusahaan'], true)) {
            return 'company_name';
        }
        if (in_array($n, ['requested date', 'request date', 'req date', 'tgl request', 'tanggal request'], true)) {
            return 'requested_date';
        }
        if (in_array($n, ['form of agreement', 'form agreement', 'form'], true)) {
            return 'form_of_agreement';
        }
        if (in_array($n, ['sent to applicant 1', 'sent applicant 1'], true)) {
            return 'sent_to_applicant_1';
        }
        if (in_array($n, ['receiving customer review 1', 'customer review 1', 'recv review 1'], true)) {
            return 'receiving_customer_review_1';
        }
        if (in_array($n, ['sent to applicant 2', 'sent applicant 2'], true)) {
            return 'sent_to_applicant_2';
        }
        if (in_array($n, ['receiving customer review 2', 'customer review 2', 'recv review 2'], true)) {
            return 'receiving_customer_review_2';
        }
        if (in_array($n, ['first draft approved', 'first draft approved date', '1st draft approved'], true)) {
            return 'first_draft_approved_date';
        }
        if (in_array($n, ['signed by mjg', 'signed by mjg date'], true)) {
            return 'signed_by_mjg_date';
        }
        if (in_array($n, ['sent to applicant final', 'sent to applicant final date', 'sent to applicant'], true)) {
            return 'sent_to_applicant_final_date';
        }
        if (in_array($n, ['original document', 'original document date', 'original doc', 'arsip'], true)) {
            return 'original_document_date';
        }
        if (in_array($n, ['document number', 'document no', 'doc no', 'doc number', 'no dokumen', 'nomor dokumen', 'no surat', 'no perjanjian', 'no kontrak'], true)) {
            return 'document_number';
        }
        if (in_array($n, ['document title', 'doc title', 'nama dokumen', 'judul dokumen', 'title', 'nama'], true)) {
            return 'document_title';
        }
        if (in_array($n, ['document title customer', 'customer document title', 'title customer'], true)) {
            return 'title_or_customer';
        }
        if (in_array($n, ['customer', 'klien', 'rs customer', 'nama customer', 'pihak kedua', 'partner'], true)) {
            return 'customer';
        }
        if (in_array($n, ['issued by', 'diterbitkan oleh', 'penerbit', 'issuer', 'penandatangan'], true)) {
            return 'issued_by';
        }
        if (in_array($n, ['principal', 'principal name', 'prinsipal', 'nama principal'], true)) {
            return 'principal_name';
        }
        if (in_array($n, ['product description', 'description', 'product', 'produk', 'deskripsi produk', 'barang'], true)) {
            return 'product_description';
        }
        if (in_array($n, ['serial number', 'serial no', 's n', 'sn', 'no seri', 'nomor seri'], true)) {
            return 'serial_number';
        }
        if (in_array($n, ['detail', 'details', 'rincian'], true)) {
            return 'detail_combo';
        }
        if (in_array($n, ['effective date', 'tanggal efektif', 'tgl efektif', 'mulai berlaku', 'start date', 'tanggal mulai'], true)) {
            return 'effective_date';
        }
        if (in_array($n, ['expiry date', 'expired date', 'expiration date', 'deadline', 'tanggal berakhir', 'tgl berakhir', 'tanggal expired', 'tgl expired', 'end date', 'berakhir'], true)) {
            return 'expiry_date';
        }
        if (in_array($n, ['status', 'process status', 'status proses', 'tahap', 'progress'], true)) {
            return 'status_proses';
        }
        if (in_array($n, ['completion date', 'tanggal selesai', 'tgl selesai', 'completed date'], true)) {
            return 'tanggal_selesai';
        }
        if (in_array($n, ['note', 'notes', 'catatan', 'keterangan'], true)) {
            return 'note';
        }
        if (in_array($n, ['created by', 'dibuat oleh', 'input by', 'pic'], true)) {
            return 'created_by_log';
        }
        if (in_array($n, ['days left', 'sisa hari', 'deadline status'], true)) {
            return 'days_left_hint';
        }

        return null;
    }

    protected static function findHeaderRowIndex(array $rawRows): ?int
    {
        $bestIdx = null;
        $bestScore = 0;

        for ($r = 0; $r < min(20, count($rawRows)); $r++) {
            $row = $rawRows[$r];
            $matchedKeys = [];
            foreach ($row as $cell) {
                $k = self::identifyColumnKey((string) $cell);
                if ($k !== null) {
                    $matchedKeys[$k] = true;
                }
            }
            $score = count($matchedKeys);
            $hasCoreCol = isset($matchedKeys['document_number'])
                || isset($matchedKeys['document_title'])
                || isset($matchedKeys['customer'])
                || isset($matchedKeys['title_or_customer'])
                || isset($matchedKeys['expiry_date'])
                || isset($matchedKeys['requested_date']);

            if ($hasCoreCol && $score >= 3 && $score > $bestScore) {
                $bestScore = $score;
                $bestIdx = $r;
            }
        }

        return $bestIdx;
    }

    protected static function buildColumnMap(array $rawRows, int $headerIdx): array
    {
        $headerRow = $rawRows[$headerIdx] ?? [];
        $nextRow = $rawRows[$headerIdx + 1] ?? [];
        $hasGroupedSubHeaders = false;

        foreach ($nextRow as $cIdx => $subVal) {
            $subKey = self::identifyColumnKey((string) $subVal);
            $parentNorm = self::normalizeHeaderLabel((string) ($headerRow[$cIdx] ?? ''));
            $prevNorm = $cIdx > 0 ? self::normalizeHeaderLabel((string) ($headerRow[$cIdx - 1] ?? '')) : '';
            if (in_array($subKey, ['product_description', 'serial_number'], true) && ($parentNorm === 'product' || $prevNorm === 'product')) {
                $hasGroupedSubHeaders = true;
                break;
            }
        }

        $colMap = [];
        foreach ($headerRow as $cIdx => $hVal) {
            $rawLabel = (string) $hVal;
            if ($hasGroupedSubHeaders && trim((string) ($nextRow[$cIdx] ?? '')) !== '') {
                $rawLabel = (string) $nextRow[$cIdx];
            }
            $key = self::identifyColumnKey($rawLabel);
            if ($key !== null && !isset($colMap[$key])) {
                $colMap[$key] = $cIdx;
            }
        }

        $dataStartIdx = $hasGroupedSubHeaders ? ($headerIdx + 2) : ($headerIdx + 1);
        return [$colMap, $dataStartIdx, $hasGroupedSubHeaders];
    }

    protected static function isRowCompletelyEmpty(array $cells): bool
    {
        foreach ($cells as $c) {
            if (trim((string) $c) !== '') {
                return false;
            }
        }
        return true;
    }

    protected static function looksLikeLegendOrFooterRow(array $cells): bool
    {
        $joined = strtoupper(trim(implode(' ', array_filter($cells, fn ($v) => trim((string) $v) !== ''))));
        if ($joined === '') {
            return true;
        }
        if (str_starts_with($joined, 'LEGEND') || str_contains($joined, 'PAST DEADLINE / ED') || str_contains($joined, 'TOTAL:')) {
            return true;
        }
        return false;
    }

    protected static function mapRowToAgreement(
        array $cells,
        array $colMap,
        array $metaInfo,
        bool $hasProductSubHeaders,
        string $docTypeMode,
        string $defaultDept,
        string $statusMode,
        string $fallbackCreatorCode,
        array $dateCols,
        int $excelRowNum,
        string $sheetName
    ): ?array {
        $get = fn (string $key): string => isset($colMap[$key]) ? trim((string) ($cells[$colMap[$key]] ?? '')) : '';

        $rawDocType = $get('doc_type');
        $rawDept = strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', $get('department')));
        $rawNo = $get('no');
        $rawDocNo = $get('document_number');
        $rawTitle = $get('document_title');
        $rawCustomer = $get('customer');
        $rawComboTitle = $get('title_or_customer');
        $rawIssuedBy = $get('issued_by');
        $rawPrincipal = $get('principal_name');
        $rawProduct = $get('product_description');
        $rawSerial = $get('serial_number');
        $rawDetailCombo = $get('detail_combo');
        $rawEff = $get('effective_date');
        $rawExp = $get('expiry_date');
        $rawStatus = $get('status_proses');
        $rawCompletedDate = $get('tanggal_selesai');
        $rawNote = $get('note');
        $rawCreatedBy = $get('created_by_log');
        $rawCompany = $get('company_name');
        $rawReqDate = $get('requested_date');
        $rawForm = $get('form_of_agreement');
        $rawSent1 = $get('sent_to_applicant_1');
        $rawRecv1 = $get('receiving_customer_review_1');
        $rawSent2 = $get('sent_to_applicant_2');
        $rawRecv2 = $get('receiving_customer_review_2');
        $rawFirstApp = $get('first_draft_approved_date');
        $rawSignedMjg = $get('signed_by_mjg_date');
        $rawSentFinal = $get('sent_to_applicant_final_date');
        $rawOrigDoc = $get('original_document_date');

        $detailParsed = self::parseDetailCombo($rawDetailCombo);
        if ($rawIssuedBy === '' && $detailParsed['issued_by'] !== '') {
            $rawIssuedBy = $detailParsed['issued_by'];
        }
        if ($rawPrincipal === '' && $detailParsed['principal_name'] !== '') {
            $rawPrincipal = $detailParsed['principal_name'];
        }
        if ($rawProduct === '' && $detailParsed['product_description'] !== '') {
            $rawProduct = $detailParsed['product_description'];
        }
        if ($rawSerial === '' && $detailParsed['serial_number'] !== '') {
            $rawSerial = $detailParsed['serial_number'];
        }

        if ($rawTitle === '' && $rawCustomer === '' && $rawComboTitle === '' && $rawProduct === '' && $rawDocNo === '') {
            return null;
        }

        $docType = self::resolveRowDocType(
            $docTypeMode,
            $rawDocType,
            (string) ($metaInfo['doc_type'] ?? ''),
            $colMap,
            $detailParsed['type_hint'],
            $rawTitle,
            $rawCustomer,
            $rawPrincipal,
            $rawIssuedBy,
            $hasProductSubHeaders
        );

        $department = $rawDept !== '' ? $rawDept : ($metaInfo['dept'] !== '' ? $metaInfo['dept'] : $defaultDept);

        $effParsed = self::parseFlexibleDate($rawEff, isset($dateCols[$colMap['effective_date'] ?? -1]) || is_numeric($rawEff));
        $expParsed = self::parseFlexibleDate($rawExp, isset($dateCols[$colMap['expiry_date'] ?? -1]) || is_numeric($rawExp));

        $effectiveDate = $effParsed['ymd'] ?? null;
        $effectiveDateNa = ($effectiveDate === null) ? 1 : 0;
        $expiryDate = $expParsed['ymd'] ?? null;
        $expiryDateNa = ($expiryDate === null) ? 1 : 0;

        $docNumber = $rawDocNo !== '' ? $rawDocNo : 'N/A';
        $serialNumber = $rawSerial !== '' ? $rawSerial : 'N/A';

        $finalDocTitle = null;
        $finalCustomer = '';
        $finalProductDesc = '';
        $finalIssuedBy = null;
        $finalPrincipal = null;

        if ($docType === 'COMPANY') {
            $finalDocTitle = $rawTitle !== '' ? $rawTitle : ($rawComboTitle !== '' ? $rawComboTitle : ($rawProduct !== '' ? $rawProduct : $rawCustomer));
            $finalIssuedBy = $rawIssuedBy !== '' ? $rawIssuedBy : ($rawCustomer !== '' ? $rawCustomer : 'Internal Company Record');
            $finalCustomer = $finalIssuedBy;
            $finalProductDesc = $finalDocTitle !== '' ? $finalDocTitle : 'Original Company Document';
            $finalDocTitle = $finalProductDesc;
        } elseif ($docType === 'PRINCIPAL') {
            $finalDocTitle = $rawTitle !== '' ? $rawTitle : ($rawComboTitle !== '' ? $rawComboTitle : ($rawProduct !== '' ? $rawProduct : 'Principal Document'));
            $finalPrincipal = $rawPrincipal !== '' ? $rawPrincipal : ($rawCustomer !== '' ? $rawCustomer : ($rawIssuedBy !== '' ? $rawIssuedBy : 'Principal Partner'));
            $finalIssuedBy = $rawIssuedBy !== '' ? $rawIssuedBy : $finalPrincipal;
            $finalCustomer = $finalPrincipal;
            $finalProductDesc = $finalDocTitle;
        } else {
            $finalCustomer = $rawCustomer !== '' ? $rawCustomer : ($rawComboTitle !== '' ? $rawComboTitle : ($rawTitle !== '' ? $rawTitle : $rawIssuedBy));
            $finalProductDesc = $rawProduct !== '' ? $rawProduct : ($rawTitle !== '' ? $rawTitle : ($rawComboTitle !== '' ? $rawComboTitle : 'Cooperation Agreement'));
            $finalDocTitle = $rawTitle !== '' && $rawTitle !== $finalCustomer ? $rawTitle : null;
            if ($finalCustomer === '') {
                $finalCustomer = $finalProductDesc;
            }
        }

        if ($finalCustomer === '' && $finalProductDesc === '' && ($finalDocTitle ?? '') === '') {
            return null;
        }

        [$statusProses, $tanggalSelesai, $statusReason] = self::resolveProcessStatus(
            $statusMode,
            $rawStatus,
            $rawCompletedDate,
            $rawNote,
            $docNumber,
            $effectiveDate,
            $effectiveDateNa,
            $expiryDate,
            $expiryDateNa
        );

        $noUrut = null;
        if ($rawNo !== '' && ctype_digit(preg_replace('/\D/', '', $rawNo))) {
            $cand = (int) preg_replace('/\D/', '', $rawNo);
            $isGenericRowCounter = isset($colMap['title_or_customer']) && !isset($colMap['doc_type']);
            if (!$isGenericRowCounter && $cand > 0) {
                $noUrut = $cand;
            }
        }

        $note = $rawNote !== '' ? $rawNote : 'N/A';

        $createdByCode = strtoupper($fallbackCreatorCode ?: 'SYS');
        $createdByLog = $rawCreatedBy;
        if ($createdByLog !== '' && preg_match('/^([A-Z0-9_-]{2,15})\b/i', $createdByLog, $cm)) {
            $createdByCode = strtoupper($cm[1]);
        } elseif ($createdByLog === '') {
            $createdByLog = format_created_by_stamp($createdByCode, date('Y-m-d'));
        }

        $expInfo = get_expiry_info($expiryDate, $expiryDateNa);
        $deadlineTier = self::resolveDeadlineTier($expInfo, $expiryDateNa);
        $cleanShortLabel = preg_replace('/\s*\(Fase\s+H-\d+\)/i', '', (string) ($expInfo['short_label'] ?? 'Active'));

        $rowClass = match ($statusProses) {
            'SELESAI'  => 'row-completed',
            'CANCELED' => 'row-canceled',
            default    => ($expInfo['row_class'] ?? 'row-active'),
        };

        $reqParsed = self::parseFlexibleDate($rawReqDate, isset($dateCols[$colMap['requested_date'] ?? -1]) || is_numeric($rawReqDate));
        $requestedDateYmd = $reqParsed['ymd'] ?? null;

        return [
            'source_sheet'                => $sheetName,
            'source_row'                  => $excelRowNum,
            'doc_type'                    => $docType,
            'department'                  => $department,
            'company_name'                => $rawCompany !== '' ? $rawCompany : 'Medquest Jaya Global',
            'no_urut_dokumen'             => $noUrut,
            'document_number'             => ($docType === 'DRAFTING_REVIEW' && $rawDocNo === '') ? '' : $docNumber,
            'document_title'              => $finalDocTitle,
            'issued_by'                   => $finalIssuedBy,
            'principal_name'              => $finalPrincipal,
            'customer'                    => $finalCustomer,
            'product_description'         => $finalProductDesc,
            'form_of_agreement'           => $rawForm !== '' ? $rawForm : null,
            'requested_date'              => $requestedDateYmd,
            'sent_to_applicant_1'         => $rawSent1 !== '' ? $rawSent1 : null,
            'receiving_customer_review_1' => $rawRecv1 !== '' ? $rawRecv1 : null,
            'sent_to_applicant_2'         => $rawSent2 !== '' ? $rawSent2 : null,
            'receiving_customer_review_2' => $rawRecv2 !== '' ? $rawRecv2 : null,
            'first_draft_approved_date'   => $rawFirstApp !== '' ? $rawFirstApp : null,
            'signed_by_mjg_date'          => $rawSignedMjg !== '' ? $rawSignedMjg : null,
            'sent_to_applicant_final_date'=> $rawSentFinal !== '' ? $rawSentFinal : null,
            'original_document_date'      => $rawOrigDoc !== '' ? $rawOrigDoc : null,
            'serial_number'               => $serialNumber,
            'effective_date'              => $effectiveDate,
            'effective_date_na'           => $effectiveDateNa,
            'expiry_date'                 => $expiryDate,
            'expiry_date_na'              => $expiryDateNa,
            'status_proses'               => $statusProses,
            'tanggal_selesai'             => $tanggalSelesai,
            'status_reason'               => $statusReason,
            'note'                        => $note,
            'created_by_code'             => $createdByCode,
            'created_by_log'              => $createdByLog,
            'deadline_tier'               => $deadlineTier,
            'expiry_badge_class'          => $expInfo['badge_class'] ?? 'badge-active',
            'expiry_short_label'          => trim((string) $cleanShortLabel),
            'row_class'                   => $rowClass,
            'date_warnings'               => array_values(array_filter([
                isset($effParsed['invalid_raw']) ? 'Effective Date unrecognized: ' . $effParsed['invalid_raw'] : '',
                isset($expParsed['invalid_raw']) ? 'Expiry Date unrecognized: ' . $expParsed['invalid_raw'] : '',
            ])),
        ];
    }

    protected static function parseDetailCombo(string $rawDetail): array
    {
        $res = [
            'type_hint'           => '',
            'issued_by'           => '',
            'principal_name'      => '',
            'product_description' => '',
            'serial_number'       => '',
        ];
        if ($rawDetail === '') {
            return $res;
        }

        $lines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\n|\r/', $rawDetail) ?: [])));
        foreach ($lines as $ln) {
            if (preg_match('/^Principal:\s*(.+)$/i', $ln, $m)) {
                $res['principal_name'] = trim($m[1]);
                $res['type_hint'] = 'PRINCIPAL';
            } elseif (preg_match('/^Issued\s*By:\s*(.+)$/i', $ln, $m)) {
                $res['issued_by'] = trim($m[1]);
                if ($res['type_hint'] === '') {
                    $res['type_hint'] = 'COMPANY';
                }
            } elseif (preg_match('/^S\/N:\s*(.+)$/i', $ln, $m)) {
                $res['serial_number'] = trim($m[1]);
                $res['type_hint'] = 'COOPERATION';
            } elseif ($res['product_description'] === '') {
                $res['product_description'] = $ln;
            }
        }

        return $res;
    }

    protected static function resolveRowDocType(
        string $docTypeMode,
        string $rawDocType,
        string $metaDocType,
        array $colMap,
        string $detailTypeHint,
        string $rawTitle,
        string $rawCustomer,
        string $rawPrincipal,
        string $rawIssuedBy,
        bool $hasProductSubHeaders
    ): string {
        if ($docTypeMode !== 'AUTO') {
            return $docTypeMode;
        }

        $tUpper = strtoupper(trim($rawDocType));
        if ($tUpper !== '') {
            if (str_contains($tUpper, 'DRAFT') || str_contains($tUpper, 'REVIEW LOG')) {
                return 'DRAFTING_REVIEW';
            }
            if (str_contains($tUpper, 'PRIN')) {
                return 'PRINCIPAL';
            }
            if (str_contains($tUpper, 'COMP') || str_contains($tUpper, 'PERUSAHAAN') || str_contains($tUpper, 'ORIGINAL')) {
                return 'COMPANY';
            }
            if (str_contains($tUpper, 'COOP') || str_contains($tUpper, 'KERJA') || str_contains($tUpper, 'PKS') || str_contains($tUpper, 'KSO')) {
                return 'COOPERATION';
            }
        }

        if (isset($colMap['requested_date']) || isset($colMap['form_of_agreement']) || isset($colMap['sent_to_applicant_1'])) {
            return 'DRAFTING_REVIEW';
        }

        if ($detailTypeHint !== '') {
            return $detailTypeHint;
        }

        if ($metaDocType !== '') {
            return $metaDocType;
        }

        if ($rawPrincipal !== '') {
            return 'PRINCIPAL';
        }
        if ($rawCustomer !== '' || $hasProductSubHeaders) {
            return 'COOPERATION';
        }
        if (isset($colMap['issued_by']) && !isset($colMap['principal_name']) && !isset($colMap['customer'])) {
            return 'COMPANY';
        }
        if ($rawIssuedBy !== '' && $rawTitle !== '') {
            return 'COMPANY';
        }

        return 'COOPERATION';
    }

    protected static function resolveProcessStatus(
        string $statusMode,
        string $rawStatus,
        string $rawCompletedDate,
        string $rawNote,
        string $docNumber,
        ?string $effectiveDate,
        int $effectiveDateNa,
        ?string $expiryDate,
        int $expiryDateNa
    ): array {
        $completedDate = null;
        if ($rawCompletedDate !== '') {
            $parsedDone = self::parseFlexibleDate($rawCompletedDate);
            $completedDate = $parsedDone['ymd'] ?? null;
        }

        if ($rawStatus !== '') {
            $lines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\n|\r/', $rawStatus) ?: [])));
            if (count($lines) > 1 && $completedDate === null) {
                $secondDate = self::parseFlexibleDate($lines[1]);
                $completedDate = $secondDate['ymd'] ?? null;
            }
            $sUpper = strtoupper($rawStatus);
            if (preg_match('/CANCEL|CANCELED|CANCELLED|BATAL/', $sUpper)) {
                return ['CANCELED', null, 'Status column (' . trim($lines[0] ?? $rawStatus) . ')'];
            }
            if (preg_match('/SELESAI|COMPLETE|COMPLETED|\bACC\b|\bDONE\b|FINAL|SIGNED|APPROVED/', $sUpper)) {
                return ['SELESAI', $completedDate ?: date('Y-m-d'), 'Status column (' . trim($lines[0] ?? $rawStatus) . ')'];
            }
            if (preg_match('/BERJALAN|ON\s*-?\s*PROCESS|IN\s*-?\s*PROGRESS|ONGOING|ON\s+GOING|\bPROSES\b|\bPROCESS\b|\bACTIVE\b|\bAKTIF\b|REVIEW/', $sUpper)) {
                return ['BERJALAN', null, 'Status column (' . trim($lines[0] ?? $rawStatus) . ')'];
            }
            if (preg_match('/PENGAJUAN|SUBMISSION|SUBMIT|DRAFT|\bNEW\b|\bBARU\b|PENDING|USULAN|\bOPEN\b/', $sUpper)) {
                return ['PENGAJUAN', null, 'Status column (' . trim($lines[0] ?? $rawStatus) . ')'];
            }
        }

        if ($statusMode !== 'AUTO') {
            return [
                $statusMode,
                $statusMode === 'SELESAI' ? ($completedDate ?: date('Y-m-d')) : null,
                'Selected import rule',
            ];
        }

        $noteUpper = strtoupper(trim($rawNote));
        if ($noteUpper !== '' && $noteUpper !== 'N/A') {
            if (preg_match('/\bSELESAI\b|\bCOMPLETED?\b|DI-?ACC|SUDAH ACC|TELAH ACC|TELAH SELESAI|FINISHED/', $noteUpper)) {
                return ['SELESAI', $completedDate ?: date('Y-m-d'), 'Auto from note (Completed)'];
            }
            if (preg_match('/PENGAJUAN|MENUNGGU|USULAN|BELUM TERBIT|SUBMISSION|BELUM DITANDATANGANI|SUBMITTED|OSS-RBA|PERMOHONAN/', $noteUpper)) {
                return ['PENGAJUAN', null, 'Auto from note (Submission)'];
            }
            if (preg_match('/BERJALAN|ON\s*-?\s*PROCESS|IN\s*-?\s*PROGRESS|PROSES|REVIEW|VERIFIKASI|KONTRAK AKTIF|DRAFT PERPANJANGAN|TAHUN BERJALAN|DIARSIPKAN|DITANDATANGANI/', $noteUpper)) {
                return ['BERJALAN', null, 'Auto from note (On Process)'];
            }
        }

        $todayYmd = date('Y-m-d');
        $hasValidDocNo = trim($docNumber) !== '' && strtoupper(trim($docNumber)) !== 'N/A';

        if (!$hasValidDocNo || $effectiveDateNa === 1 || ($effectiveDate !== null && $effectiveDate > $todayYmd)) {
            return ['PENGAJUAN', null, 'Auto from dates/number (Submission)'];
        }

        if ($expiryDateNa === 0 && $expiryDate !== null && $expiryDate < $todayYmd) {
            return ['BERJALAN', null, 'Auto from expired contract needing renewal (On Process)'];
        }

        return ['BERJALAN', null, 'Auto from active effective period (On Process)'];
    }

    protected static function resolveDeadlineTier(array $expInfo, int $expiryDateNa): string
    {
        if ($expiryDateNa === 1) {
            return 'PERMANENT';
        }
        $status = (string) ($expInfo['status'] ?? 'active');
        $days = (int) ($expInfo['days'] ?? 9999);
        if ($status === 'expired' || $days < 0) {
            return 'EXPIRED';
        }
        if ($days <= 90) {
            return 'NEAR_DEADLINE';
        }
        return 'FAR_ACTIVE';
    }

    protected static function buildSummary(array $parsedRows, array $skippedRows): array
    {
        $summary = [
            'total'          => count($parsedRows),
            'skipped'        => count($skippedRows),
            'expired'        => 0,
            'near_deadline'  => 0,
            'far_active'     => 0,
            'permanent'      => 0,
            'submission'     => 0,
            'in_progress'    => 0,
            'completed'      => 0,
            'canceled'       => 0,
            'cooperation'    => 0,
            'company'        => 0,
            'principal'      => 0,
            'drafting_review'=> 0,
        ];

        foreach ($parsedRows as $row) {
            match ($row['deadline_tier']) {
                'EXPIRED'       => $summary['expired']++,
                'NEAR_DEADLINE' => $summary['near_deadline']++,
                'PERMANENT'     => $summary['permanent']++,
                default         => $summary['far_active']++,
            };
            match ($row['status_proses']) {
                'SELESAI'  => $summary['completed']++,
                'BERJALAN' => $summary['in_progress']++,
                'CANCELED' => $summary['canceled']++,
                default    => $summary['submission']++,
            };
            match ($row['doc_type']) {
                'COMPANY'         => $summary['company']++,
                'PRINCIPAL'       => $summary['principal']++,
                'DRAFTING_REVIEW' => $summary['drafting_review']++,
                default           => $summary['cooperation']++,
            };
        }

        return $summary;
    }
}
