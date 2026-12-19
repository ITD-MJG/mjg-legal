<?php

namespace App\Services\Import;

use App\Services\Agreements\DateFormatter;
use App\Services\Export\XlsxWriter;

class TemplateBuilder
{
    public function filename(string $templateType = 'ALL'): string
    {
        $type = strtoupper(trim($templateType));
        if (! in_array($type, ['ALL', 'COOPERATION', 'COMPANY', 'PRINCIPAL', 'DRAFTING_REVIEW'], true)) {
            $type = 'ALL';
        }

        return 'Medquest_Import_Template_'.$type.'.xlsx';
    }

    public function generateTemplateXlsx(string $templateType, string $userCode = 'SYS', ?string $logoPath = null): string
    {
        return $this->generate($templateType, $userCode, $logoPath);
    }

    public function generate(string $templateType, string $userCode = 'SYS', ?string $logoPath = null): string
    {
        $dates = new DateFormatter;
        $type = strtoupper(trim($templateType));
        if (! in_array($type, ['ALL', 'COOPERATION', 'COMPANY', 'PRINCIPAL', 'DRAFTING_REVIEW'], true)) {
            $type = 'ALL';
        }

        $todayPlus10 = $dates->format(date('Y-m-d', strtotime('+10 days')));
        $todayMinus15 = $dates->format(date('Y-m-d', strtotime('-15 days')));
        $todayPlus300 = $dates->format(date('Y-m-d', strtotime('+300 days')));
        $effPast = $dates->format(date('Y-m-d', strtotime('-65 days')));
        $stamp = $dates->createdByStamp($userCode ?: 'SYS', date('Y-m-d'));

        $formMeta = [
            'doc_no' => 'MJG-IMP-'.$type.'-'.date('dmy'),
            'effective_date' => strtoupper(date('d M Y')),
            'revision_no' => '01',
            'page_no' => '1 of 1',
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

            return XlsxWriter::generate(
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

            return XlsxWriter::generate(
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

            return XlsxWriter::generate(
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

            return XlsxWriter::generate(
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

        return XlsxWriter::generate(
            'All Types Import Template',
            'MEDQUEST LEGAL DOCUMENTS IMPORT TEMPLATE',
            'Template Import Semua Tipe Dokumen (COOPERATION / COMPANY / PRINCIPAL)',
            $columns,
            $rows,
            $formMeta,
            $logoPath
        );
    }
}
