<?php

namespace App\Services;

class ExportDatasetService
{
    public function __construct(
        private AgreementQueryService $queries,
        private DraftingReviewService $drafting
    ) {
    }

    public function buildExportDataset(string $datasetMode, array $agreements, array $deadlines, array $filters): array
    {
        $selectedDept = $filters['selectedDept'] ?? 'ALL';
        $selectedCompany = $filters['selectedCompany'] ?? 'ALL';
        $selectedDocType = $filters['selectedDocType'] ?? 'ALL';
        $selectedProses = $filters['selectedProses'] ?? 'ALL';
        $selectedStatus = $filters['selectedStatus'] ?? 'ALL';
        $selectedDateField = $filters['selectedDateField'] ?? 'expiry_date';
        $dateFrom = $filters['dateFrom'] ?? '';
        $dateTo = $filters['dateTo'] ?? '';
        $dateFromYmd = $filters['dateFromYmd'] ?? null;
        $dateToYmd = $filters['dateToYmd'] ?? null;
        $searchQuery = $filters['searchQuery'] ?? '';
        $dateStamp = date('Y-m-d');

        $dateRangeText = '';
        if ($dateFromYmd !== null || $dateToYmd !== null) {
            $fieldName = match ($selectedDateField) {
                'effective_date'  => 'Effective Date',
                'created_at'      => 'Input Date',
                'tanggal_selesai' => 'Completed Date',
                default           => 'Expiry Date',
            };
            $dateRangeText = $fieldName . ': ' . ($dateFrom ?: 'Start') . ' - ' . ($dateTo ?: 'End');
        }

        $deptTagCode = preg_replace('/[^A-Z0-9_-]/', '', $selectedDept) ?: 'ALL';
        $typeTagCode = $datasetMode === 'deadlines'
            ? 'DL'
            : match ($selectedDocType) {
                'COMPANY'         => 'COMP',
                'PRINCIPAL'       => 'PRIN',
                'COOPERATION'     => 'COOP',
                'DRAFTING_REVIEW' => 'DRF',
                default           => 'ALL',
            };
        $prosesTagCode = match ($selectedProses) {
            'SELESAI'   => '-ACC',
            'CANCELED'  => '-CAN',
            'PENGAJUAN' => '-SUB',
            'BERJALAN'  => '-PRO',
            default     => '',
        };
        $formDocNo = ($datasetMode === 'agreements' && $selectedDocType === 'DRAFTING_REVIEW')
            ? 'MJG-FOR-LAC.12-001-02'
            : ('MJG-EXP-' . $typeTagCode . '-' . $deptTagCode . $prosesTagCode . '-' . date('dmy'));
        $formMeta = [
            'doc_no'         => $formDocNo,
            'effective_date' => ($datasetMode === 'agreements' && $selectedDocType === 'DRAFTING_REVIEW') ? '19 MAY 2022' : strtoupper(date('d M Y')),
            'revision_no'    => ($datasetMode === 'agreements' && $selectedDocType === 'DRAFTING_REVIEW') ? '00' : '01',
            'page_no'        => '1 of 1',
            'show_form_meta' => ($selectedCompany === 'Medquest Jaya Global'),
        ];

        if ($datasetMode === 'deadlines') {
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
            foreach ($deadlines as $idx => $item) {
                $expInfo = get_expiry_info($item['expiry_date']);
                $rowState = $this->queries->resolveExportRowState($item, $expInfo);
                $rowProses = strtoupper(trim((string) ($item['status_proses'] ?? 'PENGAJUAN')));
                $pMeta = get_process_status_meta($rowProses);
                $displayTitle = !empty($item['customer']) ? $item['customer'] : ($item['document_title'] ?: 'Document #' . $item['id']);
                $displaySub = !empty($item['product_description']) ? $item['product_description'] : ($item['issued_by'] ?: '-');
                $createdText = (string) ($item['created_by_log'] ?: ($item['created_by_code'] ?? '-'));

                $rows[] = [
                    'row_state' => $rowState,
                    'cells' => [
                        ['text' => (string) ($idx + 1), 'center' => true],
                        ['text' => (string) $item['department'], 'center' => true, 'bold' => true],
                        ['text' => (string) (($item['company_name'] ?? '') ?: '-')],
                        ['text' => $displayTitle . "\n" . $displaySub],
                        ['text' => (string) ($item['document_number'] ?: 'N/A')],
                        ['text' => format_date_medquest($item['expiry_date']), 'center' => true],
                        ['text' => $this->queries->sanitizeExportLabel($expInfo['short_label']), 'center' => true],
                        ['text' => $pMeta['label'], 'center' => true],
                        ['text' => $createdText],
                    ],
                ];
            }

            $deptTag = $selectedDept !== 'ALL' ? $selectedDept : 'ALL';
            $subParts = [
                'Department: ' . ($selectedDept === 'ALL' ? 'All Departments' : $selectedDept),
                'Company: ' . ($selectedCompany === 'ALL' ? 'All Companies' : $selectedCompany),
            ];
            if ($dateRangeText !== '') {
                $subParts[] = $dateRangeText;
            }
            $subParts[] = 'Exported: ' . strtoupper(date('d M Y H:i'));
            $subParts[] = 'Total: ' . count($rows) . ' document(s)';

            return [
                'sheet_title'   => 'Deadline Monitoring',
                'title'         => 'DEADLINE MONITORING (H-90 TO H-0)',
                'subtitle'      => implode(' | ', $subParts),
                'filename'      => 'Medquest_Deadlines_' . preg_replace('/[^A-Za-z0-9_-]/', '_', $deptTag) . '_' . $dateStamp,
                'form_meta'     => $formMeta,
                'header_groups' => [],
                'columns'       => $columns,
                'rows'          => $rows,
            ];
        }

        $headerGroups = [];
        if ($selectedDocType === 'PRINCIPAL') {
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
        } elseif ($selectedDocType === 'COOPERATION') {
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
        } elseif ($selectedDocType === 'COMPANY') {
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
        } elseif ($selectedDocType === 'DRAFTING_REVIEW') {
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

        if ($selectedDocType === 'DRAFTING_REVIEW') {
            $drMeta = $this->drafting->getDraftingDocMapAndSuggestions();
            $docMapById = $drMeta['doc_map'];
            usort($agreements, fn ($a, $b) => compare_drafting_review_rows($a, $b, $docMapById, false));
        }

        $rows = [];
        foreach ($agreements as $idx => $row) {
            $rowType = strtoupper(trim((string) ($row['doc_type'] ?? 'COOPERATION')));
            $isExpNa = !empty($row['expiry_date_na']) || empty($row['expiry_date']);
            $expInfo = get_expiry_info($row['expiry_date'], $isExpNa);
            $effFormatted = format_date_medquest($row['effective_date'], $row['effective_date_na']);
            $expFormatted = format_date_medquest($row['expiry_date'], $isExpNa);
            $rowState = $this->queries->resolveExportRowState($row, $expInfo);

            $rowProses = strtoupper(trim((string) ($row['status_proses'] ?? 'PENGAJUAN')));
            $pMeta = get_process_status_meta($rowProses);
            $noteText = (string) ($row['note'] ?: 'N/A');
            $createdByText = (string) ($row['created_by_log'] ?: ($row['created_by_code'] ?? '-'));
            $docOrderNo = (string) (!empty($row['no_urut_dokumen']) ? $row['no_urut_dokumen'] : ($idx + 1));

            $rowCompanyText = (string) (($row['company_name'] ?? '') ?: '-');

            if ($selectedDocType === 'PRINCIPAL') {
                $cells = [
                    ['text' => $docOrderNo, 'center' => true],
                    ['text' => $rowCompanyText],
                    ['text' => (string) ($row['document_title'] ?: $row['product_description'] ?: '-')],
                    ['text' => (string) ($row['document_number'] ?: 'N/A'), 'center' => true],
                    ['text' => (string) ($row['issued_by'] ?: $row['customer'] ?: '-')],
                    ['text' => $effFormatted, 'center' => true],
                    ['text' => $expFormatted, 'center' => true],
                    ['text' => (string) ($row['principal_name'] ?: $row['customer'] ?: '-')],
                    ['text' => $noteText],
                    ['text' => $createdByText],
                ];
            } elseif ($selectedDocType === 'COOPERATION') {
                $cells = [
                    ['text' => (string) $row['department'], 'center' => true, 'bold' => true],
                    ['text' => $rowCompanyText],
                    ['text' => (string) ($row['document_number'] ?: 'N/A'), 'center' => true],
                    ['text' => (string) ($row['customer'] ?: '-')],
                    ['text' => (string) ($row['product_description'] ?: '-')],
                    ['text' => (string) ($row['serial_number'] ?: 'N/A'), 'center' => true],
                    ['text' => $effFormatted, 'center' => true],
                    ['text' => $expFormatted, 'center' => true],
                    ['text' => $noteText],
                    ['text' => $createdByText],
                    ['text' => $docOrderNo, 'center' => true],
                ];
            } elseif ($selectedDocType === 'COMPANY') {
                $cells = [
                    ['text' => $docOrderNo, 'center' => true],
                    ['text' => $rowCompanyText],
                    ['text' => (string) ($row['document_title'] ?: $row['product_description'] ?: '-')],
                    ['text' => (string) ($row['document_number'] ?: 'N/A'), 'center' => true],
                    ['text' => (string) ($row['issued_by'] ?: $row['customer'] ?: '-')],
                    ['text' => $effFormatted, 'center' => true],
                    ['text' => $expFormatted, 'center' => true],
                    ['text' => $noteText],
                    ['text' => $createdByText],
                ];
            } elseif ($selectedDocType === 'DRAFTING_REVIEW') {
                $drDocNo = trim((string) ($row['document_number'] ?? ''));
                $cells = [
                    ['text' => format_optional_date_medquest($row['requested_date'] ?? null, ''), 'center' => true],
                    ['text' => (string) ($row['department'] ?: '-'), 'center' => true, 'bold' => true],
                    ['text' => (string) ($row['customer'] ?: '-')],
                    ['text' => $rowCompanyText],
                    ['text' => (string) ($row['product_description'] ?: '-')],
                    ['text' => (string) ($row['form_of_agreement'] ?? '')],
                    ['text' => ($drDocNo !== '' ? $drDocNo : 'Pending (Bu Fajar)'), 'center' => true],
                    ['text' => format_optional_date_medquest($row['review_sent_1'] ?? null, ''), 'center' => true],
                    ['text' => format_optional_date_medquest($row['review_received_1'] ?? null, ''), 'center' => true],
                    ['text' => format_optional_date_medquest($row['review_sent_2'] ?? null, ''), 'center' => true],
                    ['text' => format_optional_date_medquest($row['review_received_2'] ?? null, ''), 'center' => true],
                    ['text' => format_optional_date_medquest($row['approval_print_date'] ?? null, ''), 'center' => true],
                    ['text' => format_optional_date_medquest($row['approval_signed_mjg_date'] ?? null, ''), 'center' => true],
                    ['text' => format_optional_date_medquest($row['approval_sent_date'] ?? null, ''), 'center' => true],
                    ['text' => format_optional_date_medquest($row['archived_lac_date'] ?? null, ''), 'center' => true],
                ];
            } else {
                $displayTitle = in_array($rowType, ['COOPERATION', 'DRAFTING_REVIEW'], true)
                    ? ($row['customer'] ?: '-')
                    : ($row['document_title'] ?: $row['product_description'] ?: '-');
                if ($rowType === 'COMPANY') {
                    $detailCell = 'Issued By: ' . ($row['issued_by'] ?: $row['customer'] ?: '-');
                } elseif ($rowType === 'PRINCIPAL') {
                    $detailCell = 'Principal: ' . ($row['principal_name'] ?: $row['customer'] ?: '-') . "\nIssued By: " . ($row['issued_by'] ?: '-');
                } elseif ($rowType === 'DRAFTING_REVIEW') {
                    $detailCell = ($row['product_description'] ?: '-') . (!empty($row['form_of_agreement']) ? "\nForm: " . $row['form_of_agreement'] : '');
                } else {
                    $detailCell = ($row['product_description'] ?: '-') . "\nS/N: " . ($row['serial_number'] ?: 'N/A');
                }
                $statusText = $pMeta['label'];
                if ($rowProses === 'SELESAI' && !empty($row['tanggal_selesai'])) {
                    $statusText .= "\n" . format_date_medquest($row['tanggal_selesai']);
                }

                $cells = [
                    ['text' => (string) ($idx + 1), 'center' => true],
                    ['text' => (string) $row['department'], 'center' => true, 'bold' => true],
                    ['text' => $rowCompanyText],
                    ['text' => $displayTitle],
                    ['text' => (string) ($row['document_number'] ?: 'N/A'), 'center' => true],
                    ['text' => $detailCell],
                    ['text' => $effFormatted, 'center' => true],
                    ['text' => $expFormatted, 'center' => true],
                    ['text' => $statusText, 'center' => true],
                    ['text' => $noteText],
                    ['text' => $createdByText],
                ];
            }

            $rows[] = [
                'row_state' => $rowState,
                'cells'     => $cells,
            ];
        }

        $prosesTitleSuffix = match ($selectedProses) {
            'PENGAJUAN' => ' - SUBMISSION STAGE',
            'BERJALAN'  => ' - IN PROGRESS',
            'SELESAI'   => ' - COMPLETED',
            'CANCELED'  => ' - CANCELED',
            default     => '',
        };
        $activeTableTitle = match ($selectedDocType) {
            'COMPANY'         => 'ORIGINAL COMPANY DOCUMENT' . $prosesTitleSuffix,
            'PRINCIPAL'       => 'LOG OF PRINCIPAL DOCUMENT' . $prosesTitleSuffix,
            'COOPERATION'     => 'LOG OF COOPERATION AGREEMENT' . $prosesTitleSuffix,
            'DRAFTING_REVIEW' => 'LOG OF REQUESTED DRAFTING OR REVIEW AGREEMENT AND COMPANY DOCUMENTS' . $prosesTitleSuffix,
            default           => 'MEDQUEST LEGAL DOCUMENTS LIST' . $prosesTitleSuffix,
        };

        $filterParts = [
            'Dept: ' . ($selectedDept === 'ALL' ? 'All' : $selectedDept),
            'Company: ' . ($selectedCompany === 'ALL' ? 'All' : $selectedCompany),
            'Type: ' . $selectedDocType,
            'Status: ' . ($selectedProses === 'ALL' ? 'All' : $selectedProses),
            'Deadline: ' . ($selectedStatus === 'ALL' ? 'All' : $selectedStatus),
        ];
        if ($dateRangeText !== '') {
            $filterParts[] = $dateRangeText;
        }
        if ($searchQuery !== '') {
            $filterParts[] = 'Search: "' . $searchQuery . '"';
        }
        $filterParts[] = 'Exported: ' . strtoupper(date('d M Y H:i'));
        $filterParts[] = 'Total: ' . count($rows) . ' document(s)';

        $fileDept = preg_replace('/[^A-Za-z0-9_-]/', '_', $selectedDept);
        $fileType = preg_replace('/[^A-Za-z0-9_-]/', '_', $selectedDocType);

        return [
            'sheet_title'   => $selectedDocType === 'ALL' ? 'All Documents' : ucfirst(strtolower($selectedDocType)),
            'title'         => $activeTableTitle,
            'subtitle'      => implode(' | ', $filterParts),
            'filename'      => 'Medquest_Documents_' . $fileDept . '_' . $fileType . '_' . $dateStamp,
            'form_meta'     => $formMeta,
            'header_groups' => $headerGroups,
            'columns'       => $columns,
            'rows'          => $rows,
        ];
    }

}
