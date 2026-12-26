<?php

namespace App\Services\Export;

use App\Enums\ProcessStatus;
use App\Models\DocumentType;
use App\Services\Agreements\DateFormatter;
use App\Services\Agreements\ExpiryCalculator;

class DeadlineReport
{
    public function __construct(
        private readonly DateFormatter $dates = new DateFormatter,
        private readonly ExpiryCalculator $expiry = new ExpiryCalculator,
    ) {}

    public function build(array $items, array $filters = []): array
    {
        $selectedDept = (string) ($filters['selectedDept'] ?? 'ALL');
        $selectedCompany = (string) ($filters['selectedCompany'] ?? 'ALL');
        $dateRangeText = (string) ($filters['dateRangeText'] ?? '');
        if ($dateRangeText === '' && (($filters['dateFromYmd'] ?? null) !== null || ($filters['dateToYmd'] ?? null) !== null)) {
            $dateRangeText = 'Tanggal kedaluwarsa: '.($filters['dateFrom'] ?? 'Awal').' - '.($filters['dateTo'] ?? 'Akhir');
        }
        $dateStamp = date('Y-m-d');

        $deptTagCode = preg_replace('/[^A-Z0-9_-]/', '', strtoupper($selectedDept)) ?: 'ALL';
        $formMeta = [
            'doc_no' => 'MJG-EXP-DL-'.$deptTagCode.'-'.date('dmy'),
            'effective_date' => $this->dates->format($dateStamp),
            'revision_no' => '01',
            'page_no' => '1 dari 1',
            'show_form_meta' => ($selectedCompany === 'Medquest Jaya Global'),
        ];

        $columns = [
            ['label' => 'No.', 'width' => 6],
            ['label' => 'Dept', 'width' => 9],
            ['label' => 'Company', 'width' => 22],
            ['label' => 'Customer / Document Title', 'width' => 28],
            ['label' => 'Document No.', 'width' => 18],
            ['label' => 'Expiry Date', 'width' => 14],
            ['label' => 'Days Left', 'width' => 15],
            ['label' => 'Status', 'width' => 24],
            ['label' => 'Created By', 'width' => 22],
        ];

        $rows = [];
        foreach ($items as $idx => $item) {
            $expInfo = $this->expiry->expiryInfo($item['expiry_date'] ?? null, false);
            $rowState = $this->resolveRowState($item, $expInfo);
            $status = ProcessStatus::tryFrom(strtoupper(trim((string) ($item['status_proses'] ?? 'PENGAJUAN')))) ?? ProcessStatus::PENGAJUAN;
            $displayTitle = ! empty($item['customer']) ? $item['customer'] : (($item['document_title'] ?? null) ?: 'Dokumen #'.($item['id'] ?? ''));
            $displaySub = ! empty($item['product_description']) ? $item['product_description'] : (($item['issued_by'] ?? null) ?: '-');
            $createdText = (string) (($item['created_by_log'] ?? null) ?: ($item['created_by_code'] ?? '-'));

            $rows[] = [
                'row_state' => $rowState,
                'cells' => [
                    ['text' => (string) ($idx + 1), 'center' => true],
                    ['text' => (string) ($item['department'] ?? 'ALL'), 'center' => true, 'bold' => true],
                    ['text' => (string) (($item['company_name'] ?? '') ?: '-')],
                    ['text' => $displayTitle."\n".$displaySub],
                    ['text' => (string) (($item['document_number'] ?? null) ?: 'N/A')],
                    ['text' => $this->dates->format($item['expiry_date'] ?? null), 'center' => true],
                    ['text' => $this->sanitizeLabel($expInfo['short_label']), 'center' => true],
                    ['text' => $status->label(), 'center' => true],
                    ['text' => $createdText],
                ],
            ];
        }

        $subParts = [
            'Departemen: '.($selectedDept === 'ALL' ? 'Semua departemen' : $selectedDept),
            'Perusahaan: '.($selectedCompany === 'ALL' ? 'Semua perusahaan' : $selectedCompany),
        ];
        if ($dateRangeText !== '') {
            $subParts[] = $dateRangeText;
        }
        $subParts[] = 'Diekspor: '.$this->dates->format($dateStamp).' '.date('H:i');
        $subParts[] = 'Total: '.count($rows).' dokumen';

        return [
            'sheet_title' => 'Deadline Monitoring',
            'title' => 'JATUH TEMPO DALAM 90 HARI',
            'subtitle' => implode(' | ', $subParts),
            'filename' => 'Medquest_Deadlines_'.preg_replace('/[^A-Za-z0-9_-]/', '_', strtoupper($selectedDept)).'_'.$dateStamp,
            'form_meta' => $formMeta,
            'header_groups' => [],
            'columns' => $columns,
            'rows' => $rows,
        ];
    }

    private function resolveRowState(array $row, array $expInfo): string
    {
        $docType = strtoupper(trim((string) ($row['doc_type'] ?? DocumentType::COOPERATION)));
        $status = strtoupper(trim((string) ($row['status_proses'] ?? 'PENGAJUAN')));
        $expState = (string) ($expInfo['status'] ?? 'active');

        if ($docType === DocumentType::DRAFTING_REVIEW) {
            if ($status === 'CANCELED') {
                return 'canceled';
            }
            if ($status === 'SELESAI') {
                return 'approved';
            }
            if ($expState === 'expired') {
                return 'expired';
            }
            if ($expState === 'warning') {
                return 'warning';
            }

            return 'normal';
        }

        if ($expState === 'expired') {
            return 'expired';
        }
        if ($expState === 'warning') {
            return 'warning';
        }

        return 'approved';
    }

    private function sanitizeLabel(string $label): string
    {
        $clean = preg_replace('/\x{26A0}\x{FE0F}?/u', '', $label) ?? $label;

        return trim(preg_replace('/\s+/', ' ', $clean) ?? $clean);
    }
}
