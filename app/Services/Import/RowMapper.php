<?php

namespace App\Services\Import;

use App\Services\Agreements\DateFormatter;
use App\Services\Agreements\ExpiryCalculator;

class RowMapper
{
    public function map(array $rawRows, string $docTypeMode = 'AUTO', string $defaultDept = 'LAC', string $statusMode = 'AUTO', array $context = []): array
    {
        $docTypeMode = strtoupper(trim($docTypeMode));
        if (! in_array($docTypeMode, ['AUTO', 'COOPERATION', 'COMPANY', 'PRINCIPAL', 'DRAFTING_REVIEW'], true)
            && ! preg_match('/^[A-Z0-9][A-Z0-9_-]{0,49}$/', $docTypeMode)) {
            $docTypeMode = 'AUTO';
        }
        $defaultDept = strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', trim($defaultDept))) ?: 'LAC';
        $statusMode = strtoupper(trim($statusMode));
        if (! in_array($statusMode, ['AUTO', 'PENGAJUAN', 'BERJALAN', 'SELESAI', 'CANCELED'], true)) {
            $statusMode = 'AUTO';
        }
        $fallbackCreatorCode = (string) ($context['fallbackCreatorCode'] ?? 'SYS');

        $sheets = $rawRows;
        $first = reset($sheets);
        if (! is_array($first) || ! array_key_exists('rows', $first)) {
            $sheets = [['name' => (string) ($context['sheetName'] ?? 'Sheet1'), 'rows' => $rawRows, 'date_cells' => $context['date_cells'] ?? []]];
        }

        $parsedRows = [];
        $skippedRows = [];

        foreach ($sheets as $sheet) {
            $sheetsRows = $sheet['rows'] ?? [];
            $sheetName = (string) ($sheet['name'] ?? 'Sheet1');
            if (count($sheetsRows) < 2) {
                continue;
            }
            $metaInfo = self::extractSheetMetadata($sheetsRows, $sheetName);
            $headerIdx = self::findHeaderRowIndex($sheetsRows);
            if ($headerIdx === null) {
                continue;
            }
            [$colMap, $dataStartIdx, $hasProductSubHeaders] = self::buildColumnMap($sheetsRows, $headerIdx);
            $excelDateStyles = $sheet['date_cells'] ?? [];
            for ($r = $dataStartIdx; $r < count($sheetsRows); $r++) {
                $rowCells = $sheetsRows[$r];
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
                    $skippedRows[] = ['sheet' => $sheetName, 'row' => $r + 1, 'reason' => 'No customer or document title found in row.'];

                    continue;
                }
                $parsedRows[] = $rowData;
            }
        }

        return [
            'rows' => $parsedRows,
            'skipped' => $skippedRows,
            'summary' => self::buildSummary($parsedRows, $skippedRows),
        ];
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

        $dmyDirect = (new DateFormatter)->parse($val);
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
            'JANUARI' => 'January',
            'FEBRUARI' => 'February',
            'MARET' => 'March',
            'MEI' => 'May',
            'JUNI' => 'June',
            'JULI' => 'July',
            'AGUSTUS' => 'August',
            'AGT' => 'Aug',
            'AGU' => 'Aug',
            'OKTOBER' => 'October',
            'OKT' => 'Oct',
            'NOPEMBER' => 'November',
            'NOP' => 'Nov',
            'DESEMBER' => 'December',
            'DES' => 'Dec',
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
            'sheet_name' => $sheetName,
            'doc_type' => $docTypeHint,
            'dept' => $deptHint,
            'title_hint' => $titleHint,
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
            if ($key !== null && ! isset($colMap[$key])) {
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
            $isGenericRowCounter = isset($colMap['title_or_customer']) && ! isset($colMap['doc_type']);
            if (! $isGenericRowCounter && $cand > 0) {
                $noUrut = $cand;
            }
        }

        $note = $rawNote !== '' ? $rawNote : 'N/A';

        $createdByCode = strtoupper($fallbackCreatorCode ?: 'SYS');
        $createdByLog = $rawCreatedBy;
        if ($createdByLog !== '' && preg_match('/^([A-Z0-9_-]{2,15})\b/i', $createdByLog, $cm)) {
            $createdByCode = strtoupper($cm[1]);
        } elseif ($createdByLog === '') {
            $createdByLog = (new DateFormatter)->createdByStamp($createdByCode, date('Y-m-d'));
        }

        $expInfo = (new ExpiryCalculator)->expiryInfo($expiryDate, (bool) $expiryDateNa);
        $deadlineTier = self::resolveDeadlineTier($expInfo, $expiryDateNa);
        $cleanShortLabel = preg_replace('/\s*\(Fase\s+H-\d+\)/i', '', (string) ($expInfo['short_label'] ?? 'Active'));

        $rowClass = match ($statusProses) {
            'SELESAI' => 'row-completed',
            'CANCELED' => 'row-canceled',
            default => ($expInfo['row_class'] ?? 'row-active'),
        };

        $reqParsed = self::parseFlexibleDate($rawReqDate, isset($dateCols[$colMap['requested_date'] ?? -1]) || is_numeric($rawReqDate));
        $requestedDateYmd = $reqParsed['ymd'] ?? null;

        return [
            'source_sheet' => $sheetName,
            'source_row' => $excelRowNum,
            'doc_type' => $docType,
            'department' => $department,
            'company_name' => $rawCompany !== '' ? $rawCompany : 'Medquest Jaya Global',
            'no_urut_dokumen' => $noUrut,
            'document_number' => ($docType === 'DRAFTING_REVIEW' && $rawDocNo === '') ? '' : $docNumber,
            'document_title' => $finalDocTitle,
            'issued_by' => $finalIssuedBy,
            'principal_name' => $finalPrincipal,
            'customer' => $finalCustomer,
            'product_description' => $finalProductDesc,
            'form_of_agreement' => $rawForm !== '' ? $rawForm : null,
            'requested_date' => $requestedDateYmd,
            'sent_to_applicant_1' => $rawSent1 !== '' ? $rawSent1 : null,
            'receiving_customer_review_1' => $rawRecv1 !== '' ? $rawRecv1 : null,
            'sent_to_applicant_2' => $rawSent2 !== '' ? $rawSent2 : null,
            'receiving_customer_review_2' => $rawRecv2 !== '' ? $rawRecv2 : null,
            'first_draft_approved_date' => $rawFirstApp !== '' ? $rawFirstApp : null,
            'signed_by_mjg_date' => $rawSignedMjg !== '' ? $rawSignedMjg : null,
            'sent_to_applicant_final_date' => $rawSentFinal !== '' ? $rawSentFinal : null,
            'original_document_date' => $rawOrigDoc !== '' ? $rawOrigDoc : null,
            'serial_number' => $serialNumber,
            'effective_date' => $effectiveDate,
            'effective_date_na' => $effectiveDateNa,
            'expiry_date' => $expiryDate,
            'expiry_date_na' => $expiryDateNa,
            'status_proses' => $statusProses,
            'tanggal_selesai' => $tanggalSelesai,
            'status_reason' => $statusReason,
            'note' => $note,
            'created_by_code' => $createdByCode,
            'created_by_log' => $createdByLog,
            'deadline_tier' => $deadlineTier,
            'expiry_badge_class' => $expInfo['badge_class'] ?? 'badge-active',
            'expiry_short_label' => trim((string) $cleanShortLabel),
            'row_class' => $rowClass,
            'date_warnings' => array_values(array_filter([
                isset($effParsed['invalid_raw']) ? 'Effective Date unrecognized: '.$effParsed['invalid_raw'] : '',
                isset($expParsed['invalid_raw']) ? 'Expiry Date unrecognized: '.$expParsed['invalid_raw'] : '',
            ])),
        ];
    }

    protected static function parseDetailCombo(string $rawDetail): array
    {
        $res = [
            'type_hint' => '',
            'issued_by' => '',
            'principal_name' => '',
            'product_description' => '',
            'serial_number' => '',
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
        if (isset($colMap['issued_by']) && ! isset($colMap['principal_name']) && ! isset($colMap['customer'])) {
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
                return ['CANCELED', null, 'Status column ('.trim($lines[0] ?? $rawStatus).')'];
            }
            if (preg_match('/SELESAI|COMPLETE|COMPLETED|\bACC\b|\bDONE\b|FINAL|SIGNED|APPROVED/', $sUpper)) {
                return ['SELESAI', $completedDate ?: date('Y-m-d'), 'Status column ('.trim($lines[0] ?? $rawStatus).')'];
            }
            if (preg_match('/BERJALAN|ON\s*-?\s*PROCESS|IN\s*-?\s*PROGRESS|ONGOING|ON\s+GOING|\bPROSES\b|\bPROCESS\b|\bACTIVE\b|\bAKTIF\b|REVIEW/', $sUpper)) {
                return ['BERJALAN', null, 'Status column ('.trim($lines[0] ?? $rawStatus).')'];
            }
            if (preg_match('/PENGAJUAN|SUBMISSION|SUBMIT|DRAFT|\bNEW\b|\bBARU\b|PENDING|USULAN|\bOPEN\b/', $sUpper)) {
                return ['PENGAJUAN', null, 'Status column ('.trim($lines[0] ?? $rawStatus).')'];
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

        if (! $hasValidDocNo || $effectiveDateNa === 1 || ($effectiveDate !== null && $effectiveDate > $todayYmd)) {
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
            'total' => count($parsedRows),
            'skipped' => count($skippedRows),
            'expired' => 0,
            'near_deadline' => 0,
            'far_active' => 0,
            'permanent' => 0,
            'submission' => 0,
            'in_progress' => 0,
            'completed' => 0,
            'canceled' => 0,
            'cooperation' => 0,
            'company' => 0,
            'principal' => 0,
            'drafting_review' => 0,
        ];

        foreach ($parsedRows as $row) {
            match ($row['deadline_tier']) {
                'EXPIRED' => $summary['expired']++,
                'NEAR_DEADLINE' => $summary['near_deadline']++,
                'PERMANENT' => $summary['permanent']++,
                default => $summary['far_active']++,
            };
            match ($row['status_proses']) {
                'SELESAI' => $summary['completed']++,
                'BERJALAN' => $summary['in_progress']++,
                'CANCELED' => $summary['canceled']++,
                default => $summary['submission']++,
            };
            match ($row['doc_type']) {
                'COMPANY' => $summary['company']++,
                'PRINCIPAL' => $summary['principal']++,
                'DRAFTING_REVIEW' => $summary['drafting_review']++,
                default => $summary['cooperation']++,
            };
        }

        return $summary;
    }
}
