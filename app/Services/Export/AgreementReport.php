<?php

namespace App\Services\Export;

use App\Enums\ProcessStatus;
use App\Models\DocumentType;
use App\Models\User;
use App\Services\Agreements\DateFormatter;
use App\Services\Agreements\ExpiryCalculator;
use App\Services\DraftingReview\DraftingCatalog;
use App\Services\DraftingReview\DraftingSort;

class AgreementReport
{
    public function __construct(
        private readonly DateFormatter $dates = new DateFormatter,
        private readonly ExpiryCalculator $expiry = new ExpiryCalculator,
        private readonly DraftingCatalog $catalog = new DraftingCatalog,
        private readonly DraftingSort $draftingSort = new DraftingSort,
    ) {}

    public function build(array $filtered, User $user): array
    {
        $filters = (array) ($filtered['filters'] ?? $filtered);
        $selectedDept = (string) ($filters['selectedDept'] ?? 'ALL');
        $selectedCompany = (string) ($filters['selectedCompany'] ?? 'ALL');
        $selectedDocType = (string) ($filters['selectedDocType'] ?? 'ALL');
        $selectedProses = (string) ($filters['selectedProses'] ?? 'ALL');
        $selectedStatus = (string) ($filters['selectedStatus'] ?? 'all');
        $selectedDateField = (string) ($filters['selectedDateField'] ?? 'expiry_date');
        $dateFrom = (string) ($filters['dateFrom'] ?? '');
        $dateTo = (string) ($filters['dateTo'] ?? '');
        $dateFromYmd = $filtered['dateFromYmd'] ?? $filters['dateFromYmd'] ?? null;
        $dateToYmd = $filtered['dateToYmd'] ?? $filters['dateToYmd'] ?? null;
        $searchQuery = (string) ($filters['searchQuery'] ?? '');
        $dateStamp = date('Y-m-d');

        $dateRangeText = '';
        if ($dateFromYmd !== null || $dateToYmd !== null) {
            $fieldName = match ($selectedDateField) {
                'effective_date' => 'Effective Date',
                'created_at' => 'Input Date',
                'tanggal_selesai' => 'Completed Date',
                default => 'Expiry Date',
            };
            $dateRangeText = $fieldName.': '.($dateFrom ?: 'Start').' - '.($dateTo ?: 'End');
        }

        $deptTagCode = preg_replace('/[^A-Z0-9_-]/', '', strtoupper($selectedDept)) ?: 'ALL';
        $typeTagCode = match ($selectedDocType) {
            DocumentType::COMPANY => 'COMP',
            DocumentType::PRINCIPAL => 'PRIN',
            DocumentType::COOPERATION => 'COOP',
            DocumentType::DRAFTING_REVIEW => 'DRF',
            default => 'ALL',
        };
        $prosesTagCode = match ($selectedProses) {
            'SELESAI' => '-ACC',
            'CANCELED' => '-CAN',
            'PENGAJUAN' => '-SUB',
            'BERJALAN' => '-PRO',
            default => '',
        };
        $formDocNo = ($selectedDocType === DocumentType::DRAFTING_REVIEW)
            ? 'MJG-FOR-LAC.12-001-02'
            : ('MJG-EXP-'.$typeTagCode.'-'.$deptTagCode.$prosesTagCode.'-'.date('dmy'));
        $formMeta = [
            'doc_no' => $formDocNo,
            'effective_date' => $selectedDocType === DocumentType::DRAFTING_REVIEW ? '19 MAY 2022' : strtoupper(date('d M Y')),
            'revision_no' => $selectedDocType === DocumentType::DRAFTING_REVIEW ? '00' : '01',
            'page_no' => '1 of 1',
            'show_form_meta' => ($selectedCompany === 'Medquest Jaya Global'),
        ];

        $selectedTypeTitle = $selectedDocType !== 'ALL'
            ? DocumentType::where('code', $selectedDocType)->value('title')
            : null;

        $headerGroups = [];
        if ($selectedDocType === DocumentType::PRINCIPAL) {
            $columns = [
                ['label' => 'No.', 'width' => 6],
                ['label' => 'Company', 'width' => 22],
                ['label' => 'Document Title', 'width' => 28],
                ['label' => 'Document No.', 'width' => 18],
                ['label' => 'Issued by', 'width' => 24],
                ['label' => 'Effective Date', 'width' => 14],
                ['label' => 'Expiry Date', 'width' => 14],
                ['label' => 'Principal', 'width' => 20],
                ['label' => 'Note', 'width' => 26],
                ['label' => 'Created By', 'width' => 20],
            ];
        } elseif ($selectedDocType === DocumentType::COOPERATION) {
            $headerGroups = [
                ['label' => 'Department / Division', 'colspan' => 1],
                ['label' => 'Company', 'colspan' => 1],
                ['label' => 'Document Number', 'colspan' => 1],
                ['label' => 'Customer', 'colspan' => 1],
                ['label' => 'Product', 'colspan' => 2],
                ['label' => 'Effective Date', 'colspan' => 1],
                ['label' => 'Expiry Date', 'colspan' => 1],
                ['label' => 'Note', 'colspan' => 1],
                ['label' => 'Created By', 'colspan' => 1],
                ['label' => 'No.', 'colspan' => 1],
            ];
            $columns = [
                ['label' => 'Department / Division', 'width' => 12],
                ['label' => 'Company', 'width' => 22],
                ['label' => 'Document Number', 'width' => 22],
                ['label' => 'Customer', 'width' => 24],
                ['label' => 'Description', 'width' => 24],
                ['label' => 'Serial Number', 'width' => 14],
                ['label' => 'Effective Date', 'width' => 14],
                ['label' => 'Expiry Date', 'width' => 14],
                ['label' => 'Note', 'width' => 26],
                ['label' => 'Created By', 'width' => 20],
                ['label' => 'No.', 'width' => 7],
            ];
        } elseif ($selectedDocType === DocumentType::COMPANY) {
            $columns = [
                ['label' => 'No.', 'width' => 6],
                ['label' => 'Company', 'width' => 22],
                ['label' => 'Document Title', 'width' => 30],
                ['label' => 'Document No.', 'width' => 20],
                ['label' => 'Issued by', 'width' => 24],
                ['label' => 'Effective Date', 'width' => 14],
                ['label' => 'Expiry Date', 'width' => 14],
                ['label' => 'Note', 'width' => 28],
                ['label' => 'Created By', 'width' => 22],
            ];
        } elseif ($selectedDocType === DocumentType::DRAFTING_REVIEW) {
            $headerGroups = [
                ['label' => 'REQUESTED', 'colspan' => 3],
                ['label' => 'COMPANY', 'colspan' => 1],
                ['label' => 'PRODUCT', 'colspan' => 1],
                ['label' => 'Form of Agreement', 'colspan' => 1],
                ['label' => 'DOCUMENT NUMBER', 'colspan' => 1],
                ['label' => 'DATE OF REVIEW PROCESS', 'colspan' => 4],
                ['label' => 'DATE OF APPROVAL PROCESS', 'colspan' => 3],
                ['label' => 'DATE ARCHIVED BY LAC', 'colspan' => 1],
            ];
            $columns = [
                ['label' => 'DATE', 'width' => 12],
                ['label' => 'BY DEPT', 'width' => 9],
                ['label' => 'FOR (CUSTOMER NAME)', 'width' => 22],
                ['label' => 'COMPANY', 'width' => 22],
                ['label' => 'PRODUCT', 'width' => 22],
                ['label' => 'Form of Agreement', 'width' => 16],
                ['label' => 'DOCUMENT NUMBER', 'width' => 22],
                ['label' => 'SENT TO APPLICANT (1)', 'width' => 13],
                ['label' => 'RECEIVING CUSTOMER REVIEW (1)', 'width' => 14],
                ['label' => 'SENT TO APPLICANT (2)', 'width' => 13],
                ['label' => 'RECEIVING CUSTOMER REVIEW (2)', 'width' => 14],
                ['label' => 'PRINT (DRAFT APPROVED)', 'width' => 13],
                ['label' => 'SIGNED BY MJG', 'width' => 12],
                ['label' => 'SENT TO APPLICANT', 'width' => 12],
                ['label' => 'DATE ARCHIVED BY LAC', 'width' => 13],
            ];
        } else {
            $columns = [
                ['label' => 'No.', 'width' => 6],
                ['label' => 'Dept', 'width' => 9],
                ['label' => 'Company', 'width' => 22],
                ['label' => 'Document Title / Customer', 'width' => 26],
                ['label' => 'Document No.', 'width' => 18],
                ['label' => 'Detail', 'width' => 24],
                ['label' => 'Effective Date', 'width' => 14],
                ['label' => 'Expiry Date', 'width' => 14],
                ['label' => 'Status', 'width' => 16],
                ['label' => 'Note', 'width' => 24],
                ['label' => 'Created By', 'width' => 19],
            ];
        }

        $agreements = (array) ($filtered['allMatchingAgreements'] ?? []);
        if ($selectedDocType === DocumentType::DRAFTING_REVIEW) {
            try {
                $docMapById = $this->catalog->docMapAndSuggestions()['doc_map'];
            } catch (\Throwable) {
                $docMapById = [];
                foreach ($agreements as $r) {
                    if (isset($r['id'])) {
                        $docMapById[(int) $r['id']] = $r;
                    }
                }
            }
            $agreements = $this->draftingSort->sortRows($agreements, $docMapById, false);
        }

        $rows = [];
        foreach ($agreements as $idx => $row) {
            $rowType = strtoupper(trim((string) ($row['doc_type'] ?? DocumentType::COOPERATION)));
            $isExpNa = ! empty($row['expiry_date_na']) || empty($row['expiry_date']);
            $expInfo = $this->expiry->expiryInfo($row['expiry_date'] ?? null, $isExpNa);
            $effFormatted = $this->dates->format($row['effective_date'] ?? null, ! empty($row['effective_date_na']));
            $expFormatted = $this->dates->format($row['expiry_date'] ?? null, $isExpNa);
            $rowState = $this->resolveRowState($row, $expInfo);

            $rowProses = strtoupper(trim((string) ($row['status_proses'] ?? 'PENGAJUAN')));
            $pMeta = ProcessStatus::tryFrom($rowProses) ?? ProcessStatus::PENGAJUAN;
            $noteText = (string) (($row['note'] ?? null) ?: 'N/A');
            $createdByText = (string) (($row['created_by_log'] ?? null) ?: ($row['created_by_code'] ?? '-'));
            $docOrderNo = (string) (! empty($row['no_urut_dokumen']) ? $row['no_urut_dokumen'] : ($idx + 1));
            $rowCompanyText = (string) (($row['company_name'] ?? '') ?: '-');

            if ($selectedDocType === DocumentType::PRINCIPAL) {
                $cells = [
                    ['text' => $docOrderNo, 'center' => true],
                    ['text' => $rowCompanyText],
                    ['text' => (string) (($row['document_title'] ?? null) ?: ($row['product_description'] ?? null) ?: '-')],
                    ['text' => (string) (($row['document_number'] ?? null) ?: 'N/A'), 'center' => true],
                    ['text' => (string) (($row['issued_by'] ?? null) ?: ($row['customer'] ?? null) ?: '-')],
                    ['text' => $effFormatted, 'center' => true],
                    ['text' => $expFormatted, 'center' => true],
                    ['text' => (string) (($row['principal_name'] ?? null) ?: ($row['customer'] ?? null) ?: '-')],
                    ['text' => $noteText],
                    ['text' => $createdByText],
                ];
            } elseif ($selectedDocType === DocumentType::COOPERATION) {
                $cells = [
                    ['text' => (string) ($row['department'] ?? ''), 'center' => true, 'bold' => true],
                    ['text' => $rowCompanyText],
                    ['text' => (string) (($row['document_number'] ?? null) ?: 'N/A'), 'center' => true],
                    ['text' => (string) (($row['customer'] ?? null) ?: '-')],
                    ['text' => (string) (($row['product_description'] ?? null) ?: '-')],
                    ['text' => (string) (($row['serial_number'] ?? null) ?: 'N/A'), 'center' => true],
                    ['text' => $effFormatted, 'center' => true],
                    ['text' => $expFormatted, 'center' => true],
                    ['text' => $noteText],
                    ['text' => $createdByText],
                    ['text' => $docOrderNo, 'center' => true],
                ];
            } elseif ($selectedDocType === DocumentType::COMPANY) {
                $cells = [
                    ['text' => $docOrderNo, 'center' => true],
                    ['text' => $rowCompanyText],
                    ['text' => (string) (($row['document_title'] ?? null) ?: ($row['product_description'] ?? null) ?: '-')],
                    ['text' => (string) (($row['document_number'] ?? null) ?: 'N/A'), 'center' => true],
                    ['text' => (string) (($row['issued_by'] ?? null) ?: ($row['customer'] ?? null) ?: '-')],
                    ['text' => $effFormatted, 'center' => true],
                    ['text' => $expFormatted, 'center' => true],
                    ['text' => $noteText],
                    ['text' => $createdByText],
                ];
            } elseif ($selectedDocType === DocumentType::DRAFTING_REVIEW) {
                $drDocNo = trim((string) ($row['document_number'] ?? ''));
                $cells = [
                    ['text' => $this->dates->formatOptional($row['requested_date'] ?? null, ''), 'center' => true],
                    ['text' => (string) (($row['department'] ?? null) ?: '-'), 'center' => true, 'bold' => true],
                    ['text' => (string) (($row['customer'] ?? null) ?: '-')],
                    ['text' => $rowCompanyText],
                    ['text' => (string) (($row['product_description'] ?? null) ?: '-')],
                    ['text' => (string) ($row['form_of_agreement'] ?? '')],
                    ['text' => ($drDocNo !== '' ? $drDocNo : 'Pending (Bu Fajar)'), 'center' => true],
                    ['text' => $this->dates->formatOptional($row['review_sent_1'] ?? null, ''), 'center' => true],
                    ['text' => $this->dates->formatOptional($row['review_received_1'] ?? null, ''), 'center' => true],
                    ['text' => $this->dates->formatOptional($row['review_sent_2'] ?? null, ''), 'center' => true],
                    ['text' => $this->dates->formatOptional($row['review_received_2'] ?? null, ''), 'center' => true],
                    ['text' => $this->dates->formatOptional($row['approval_print_date'] ?? null, ''), 'center' => true],
                    ['text' => $this->dates->formatOptional($row['approval_signed_mjg_date'] ?? null, ''), 'center' => true],
                    ['text' => $this->dates->formatOptional($row['approval_sent_date'] ?? null, ''), 'center' => true],
                    ['text' => $this->dates->formatOptional($row['archived_lac_date'] ?? null, ''), 'center' => true],
                ];
            } else {
                $displayTitle = ! in_array($rowType, [DocumentType::COMPANY, DocumentType::PRINCIPAL], true)
                    ? (($row['customer'] ?? null) ?: '-')
                    : (($row['document_title'] ?? null) ?: ($row['product_description'] ?? null) ?: '-');
                if ($rowType === DocumentType::COMPANY) {
                    $detailCell = 'Issued By: '.(($row['issued_by'] ?? null) ?: ($row['customer'] ?? null) ?: '-');
                } elseif ($rowType === DocumentType::PRINCIPAL) {
                    $detailCell = 'Principal: '.(($row['principal_name'] ?? null) ?: ($row['customer'] ?? null) ?: '-')."\nIssued By: ".(($row['issued_by'] ?? null) ?: '-');
                } elseif ($rowType === DocumentType::DRAFTING_REVIEW) {
                    $detailCell = (($row['product_description'] ?? null) ?: '-').(! empty($row['form_of_agreement']) ? "\nForm: ".$row['form_of_agreement'] : '');
                } else {
                    $detailCell = (($row['product_description'] ?? null) ?: '-')."\nS/N: ".(($row['serial_number'] ?? null) ?: 'N/A');
                }
                $statusText = $pMeta->label();
                if ($rowProses === 'SELESAI' && ! empty($row['tanggal_selesai'])) {
                    $statusText .= "\n".$this->dates->format($row['tanggal_selesai']);
                }

                $cells = [
                    ['text' => (string) ($idx + 1), 'center' => true],
                    ['text' => (string) ($row['department'] ?? ''), 'center' => true, 'bold' => true],
                    ['text' => $rowCompanyText],
                    ['text' => $displayTitle],
                    ['text' => (string) (($row['document_number'] ?? null) ?: 'N/A'), 'center' => true],
                    ['text' => $detailCell],
                    ['text' => $effFormatted, 'center' => true],
                    ['text' => $expFormatted, 'center' => true],
                    ['text' => $statusText, 'center' => true],
                    ['text' => $noteText],
                    ['text' => $createdByText],
                ];
            }

            $rows[] = ['row_state' => $rowState, 'cells' => $cells];
        }

        $prosesTitleSuffix = match ($selectedProses) {
            'PENGAJUAN' => ' - SUBMISSION STAGE',
            'BERJALAN' => ' - IN PROGRESS',
            'SELESAI' => ' - COMPLETED',
            'CANCELED' => ' - CANCELED',
            default => '',
        };
        $activeTableTitle = $selectedDocType === 'ALL'
            ? 'MEDQUEST LEGAL DOCUMENTS LIST'.$prosesTitleSuffix
            : (($selectedTypeTitle ?: $selectedDocType).$prosesTitleSuffix);

        $filterParts = [
            'Dept: '.($selectedDept === 'ALL' ? 'All' : $selectedDept),
            'Company: '.($selectedCompany === 'ALL' ? 'All' : $selectedCompany),
            'Type: '.$selectedDocType,
            'Status: '.($selectedProses === 'ALL' ? 'All' : $selectedProses),
            'Deadline: '.($selectedStatus === 'all' ? 'All' : strtoupper($selectedStatus)),
        ];
        if ($dateRangeText !== '') {
            $filterParts[] = $dateRangeText;
        }
        if ($searchQuery !== '') {
            $filterParts[] = 'Search: "'.$searchQuery.'"';
        }
        $filterParts[] = 'Exported: '.strtoupper(date('d M Y H:i'));
        $filterParts[] = 'Total: '.count($rows).' document(s)';

        $fileDept = preg_replace('/[^A-Za-z0-9_-]/', '_', strtoupper($selectedDept));
        $fileType = preg_replace('/[^A-Za-z0-9_-]/', '_', strtoupper($selectedDocType));

        return [
            'sheet_title' => $selectedDocType === 'ALL' ? 'All Documents' : ucfirst(strtolower($selectedDocType)),
            'title' => $activeTableTitle,
            'subtitle' => implode(' | ', $filterParts),
            'filename' => 'Medquest_Documents_'.$fileDept.'_'.$fileType.'_'.$dateStamp,
            'form_meta' => $formMeta,
            'header_groups' => $headerGroups,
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
}
