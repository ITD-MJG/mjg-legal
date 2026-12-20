<?php

namespace App\Services\Import;

use App\Models\Agreement;
use App\Models\AgreementHistory;
use App\Models\Department;
use App\Models\DocumentType;
use App\Models\User;
use App\Services\Agreements\AgreementQuery;
use App\Services\Agreements\DateFormatter;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

class ImportExecutor
{
    public function __construct(
        private readonly DateFormatter $dates,
        private readonly AgreementQuery $queries,
    ) {}

    public function confirm(array $preview, array $selectedRows, array $overrides, string $duplicateMode, User $user): array
    {
        $dupMode = strtolower(trim($duplicateMode));
        if (! in_array($dupMode, ['skip', 'update', 'insert'], true)) {
            $dupMode = 'skip';
        }

        $selectedIndices = array_map('intval', $selectedRows);
        $overrideTypes = (array) ($overrides['row_doc_type'] ?? $overrides['doc_type'] ?? []);
        $overrideDepts = (array) ($overrides['row_department'] ?? $overrides['department'] ?? []);
        $overrideCompanies = (array) ($overrides['row_company'] ?? $overrides['company'] ?? []);
        $overrideStatuses = (array) ($overrides['row_status'] ?? $overrides['status'] ?? []);

        $uId = (int) $user->getKey();
        $uCode = strtoupper((string) $user->kode_singkatan);
        $privileged = $user->isPrivileged();
        $allowedDepts = $user->allowedDepartments();
        $allowedDocTypes = $user->allowedDocTypes();
        $defaultImportDept = strtoupper((string) ($preview['options']['default_dept'] ?? ($user->departemen_default ?: 'LAC'))) ?: 'LAC';
        if (! $privileged && ! in_array('ALL', $allowedDepts, true) && ! in_array($defaultImportDept, $allowedDepts, true)) {
            $defaultImportDept = ($allowedDepts[0] ?? null) ?: $defaultImportDept;
        }
        $importFileLabel = (string) ($preview['filename'] ?? 'Excel Import');

        $nextOrderByType = [
            'COOPERATION' => (int) (Agreement::where('doc_type', 'COOPERATION')->orWhereNull('doc_type')->max('no_urut_dokumen') ?? 730),
            'COMPANY' => (int) (Agreement::where('doc_type', 'COMPANY')->max('no_urut_dokumen') ?? 184),
            'PRINCIPAL' => (int) (Agreement::where('doc_type', 'PRINCIPAL')->max('no_urut_dokumen') ?? 0),
            'DRAFTING_REVIEW' => (int) (Agreement::where('doc_type', 'DRAFTING_REVIEW')->max('no_urut_dokumen') ?? 0),
        ];
        $activeDocTypeCodes = DocumentType::active()->orderBy('id')->pluck('code')->map(
            fn ($code) => strtoupper((string) $code)
        )->all();
        foreach ($activeDocTypeCodes as $activeCode) {
            if (! array_key_exists($activeCode, $nextOrderByType)) {
                $nextOrderByType[$activeCode] = (int) (Agreement::where('doc_type', $activeCode)->max('no_urut_dokumen') ?? 0);
            }
        }

        $importedCount = 0;
        $updatedCount = 0;
        $skippedCount = 0;
        $rows = (array) ($preview['rows'] ?? []);

        DB::transaction(function () use (
            $rows, $selectedIndices, $overrideTypes, $overrideDepts, $overrideCompanies, $overrideStatuses,
            $dupMode, &$nextOrderByType, &$importedCount, &$updatedCount, &$skippedCount,
            $uId, $uCode, $privileged, $allowedDepts, $allowedDocTypes, $activeDocTypeCodes, $defaultImportDept, $importFileLabel, $user
        ) {
            foreach ($selectedIndices as $idx) {
                if (! isset($rows[$idx])) {
                    continue;
                }
                $row = $rows[$idx];

                $docType = strtoupper(trim((string) ($overrideTypes[$idx] ?? $row['doc_type'] ?? 'COOPERATION')));
                if (! in_array($docType, $activeDocTypeCodes, true)) {
                    $docType = 'COOPERATION';
                }
                if (! in_array($docType, $allowedDocTypes, true)) {
                    throw new AuthorizationException('You do not have permission to import this document type.');
                }

                $department = strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', trim((string) ($overrideDepts[$idx] ?? $row['department'] ?? $defaultImportDept))) ?: '') ?: $defaultImportDept;
                if (! $privileged && ! in_array('ALL', $allowedDepts, true) && ! in_array($department, $allowedDepts, true)) {
                    $department = $defaultImportDept;
                }
                if ($privileged && $department !== '' && $department !== 'ALL') {
                    Department::firstOrCreate(['kode_dept' => $department], ['nama_dept' => $department.' Division']);
                }

                $companyName = trim((string) ($overrideCompanies[$idx] ?? $row['company_name'] ?? 'Medquest Jaya Global')) ?: 'Medquest Jaya Global';

                $statusProses = strtoupper(trim((string) ($overrideStatuses[$idx] ?? $row['status_proses'] ?? 'PENGAJUAN')));
                if (! in_array($statusProses, ['PENGAJUAN', 'BERJALAN', 'SELESAI', 'CANCELED'], true)) {
                    $statusProses = 'PENGAJUAN';
                }
                $tanggalSelesai = ($statusProses === 'SELESAI') ? (($row['tanggal_selesai'] ?? null) ?: date('Y-m-d')) : null;

                $docTitle = $row['document_title'] ?? null;
                $customer = (string) ($row['customer'] ?? '');
                $productDesc = (string) ($row['product_description'] ?? '');
                $issuedBy = $row['issued_by'] ?? null;
                $principalName = $row['principal_name'] ?? null;

                if ($docType === 'COMPANY') {
                    $docTitle = $docTitle ?: ($productDesc !== '' ? $productDesc : ($customer !== '' ? $customer : 'Original Company Document'));
                    $issuedBy = $issuedBy ?: ($customer !== '' ? $customer : 'Internal Company Record');
                    $customer = $issuedBy;
                    $productDesc = $docTitle;
                } elseif ($docType === 'PRINCIPAL') {
                    $docTitle = $docTitle ?: ($productDesc !== '' ? $productDesc : 'Principal Document');
                    $principalName = $principalName ?: ($customer !== '' ? $customer : ($issuedBy ?: 'Principal Partner'));
                    $issuedBy = $issuedBy ?: $principalName;
                    $customer = $principalName;
                    $productDesc = $docTitle;
                } else {
                    if ($customer === '') {
                        $customer = $docTitle ?: ($issuedBy ?: 'Customer');
                    }
                    if ($productDesc === '') {
                        $productDesc = $docTitle ?: 'Cooperation Agreement';
                    }
                }

                $draftingDates = [
                    'requested_date' => $row['requested_date'] ?? null,
                    'review_sent_1' => $row['sent_to_applicant_1'] ?? $row['review_sent_1'] ?? null,
                    'review_received_1' => $row['receiving_customer_review_1'] ?? $row['review_received_1'] ?? null,
                    'review_sent_2' => $row['sent_to_applicant_2'] ?? $row['review_sent_2'] ?? null,
                    'review_received_2' => $row['receiving_customer_review_2'] ?? $row['review_received_2'] ?? null,
                    'approval_print_date' => $row['first_draft_approved_date'] ?? $row['approval_print_date'] ?? null,
                    'approval_signed_mjg_date' => $row['signed_by_mjg_date'] ?? $row['approval_signed_mjg_date'] ?? null,
                    'approval_sent_date' => $row['sent_to_applicant_final_date'] ?? $row['approval_sent_date'] ?? null,
                    'archived_lac_date' => $row['original_document_date'] ?? $row['archived_lac_date'] ?? null,
                ];

                $dupModel = null;
                if ($dupMode !== 'insert') {
                    if (! empty($row['duplicate_id'])) {
                        $dupModel = $this->findVisibleAgreement((int) $row['duplicate_id'], $user);
                    }
                    if (! $dupModel && strtoupper(trim((string) ($row['document_number'] ?? ''))) !== '' && strtoupper(trim((string) $row['document_number'])) !== 'N/A') {
                        $query = DB::table('agreements')
                            ->where('doc_type', $docType)
                            ->where('department', $department)
                            ->where('document_number', $row['document_number']);
                        $this->queries->visibleTo($query, $user);
                        $foundId = $query->value('id');
                        if ($foundId) {
                            $dupModel = Agreement::find((int) $foundId);
                        }
                    }
                }

                if ($dupModel) {
                    if ($dupMode === 'skip') {
                        $skippedCount++;

                        continue;
                    }
                    $dupUpdate = array_merge([
                        'status_proses' => $statusProses,
                        'tanggal_selesai' => $tanggalSelesai,
                        'company_name' => $companyName,
                        'document_title' => $docTitle,
                        'issued_by' => $issuedBy,
                        'principal_name' => $principalName,
                        'customer' => $customer,
                        'product_description' => $productDesc,
                        'form_of_agreement' => $row['form_of_agreement'] ?? null,
                        'serial_number' => ($row['serial_number'] ?? null) ?: 'N/A',
                        'effective_date' => $row['effective_date'],
                        'effective_date_na' => (int) ($row['effective_date_na'] ?? 0),
                        'expiry_date' => $row['expiry_date'],
                        'expiry_date_na' => (int) ($row['expiry_date_na'] ?? 0),
                        'note' => ($row['note'] ?? null) ?: 'N/A',
                    ], $draftingDates);
                    if ($row['expiry_date'] !== $dupModel->expiry_date) {
                        $dupUpdate['notif_h90_sent_at'] = null;
                        $dupUpdate['notif_h60_sent_at'] = null;
                        $dupUpdate['notif_h30_sent_at'] = null;
                        $dupUpdate['notif_h14_sent_at'] = null;
                        $dupUpdate['notif_h7_sent_at'] = null;
                        $dupUpdate['notif_h3_sent_at'] = null;
                        $dupUpdate['notif_h1_sent_at'] = null;
                        $dupUpdate['notif_h0_sent_at'] = null;
                    }
                    $dupModel->update($dupUpdate);
                    AgreementHistory::create([
                        'agreement_id' => $dupModel->id,
                        'user_id' => $uId,
                        'kode_singkatan' => $uCode,
                        'tanggal_input' => date('Y-m-d'),
                        'catatan' => 'Updated via Excel Import ('.$importFileLabel.')',
                        'aksi' => 'EDIT',
                    ]);
                    $updatedCount++;

                    continue;
                }

                if (! empty($row['no_urut_dokumen'])) {
                    $seqNo = (int) $row['no_urut_dokumen'];
                    if ($seqNo > $nextOrderByType[$docType]) {
                        $nextOrderByType[$docType] = $seqNo;
                    }
                } else {
                    $nextOrderByType[$docType]++;
                    $seqNo = $nextOrderByType[$docType];
                }

                $createdAgr = Agreement::create(array_merge([
                    'doc_type' => $docType,
                    'status_proses' => $statusProses,
                    'tanggal_selesai' => $tanggalSelesai,
                    'no_urut_dokumen' => $seqNo,
                    'department' => $department,
                    'company_name' => $companyName,
                    'document_title' => $docTitle,
                    'document_number' => ($docType === 'DRAFTING_REVIEW') ? ($row['document_number'] ?? '') : (($row['document_number'] ?? null) ?: 'N/A'),
                    'issued_by' => $issuedBy,
                    'principal_name' => $principalName,
                    'customer' => $customer,
                    'product_description' => $productDesc,
                    'form_of_agreement' => $row['form_of_agreement'] ?? null,
                    'serial_number' => ($row['serial_number'] ?? null) ?: 'N/A',
                    'effective_date' => $row['effective_date'],
                    'effective_date_na' => (int) ($row['effective_date_na'] ?? 0),
                    'expiry_date' => $row['expiry_date'],
                    'expiry_date_na' => (int) ($row['expiry_date_na'] ?? 0),
                    'note' => ($row['note'] ?? null) ?: 'N/A',
                    'created_by_user_id' => $uId,
                    'created_by_code' => ($row['created_by_code'] ?? null) ?: $uCode,
                    'created_by_log' => ($row['created_by_log'] ?? null) ?: $this->dates->createdByStamp($uCode, date('Y-m-d')),
                ], $draftingDates));

                AgreementHistory::create([
                    'agreement_id' => $createdAgr->id,
                    'user_id' => $uId,
                    'kode_singkatan' => $uCode,
                    'tanggal_input' => date('Y-m-d'),
                    'catatan' => 'Imported from Excel ('.$importFileLabel.') | '.($row['status_reason'] ?? ''),
                    'aksi' => 'CREATE',
                ]);
                $importedCount++;
            }
        });

        return ['imported' => $importedCount, 'updated' => $updatedCount, 'skipped' => $skippedCount];
    }

    private function findVisibleAgreement(int $id, User $user): ?Agreement
    {
        $query = DB::table('agreements')->where('id', $id);
        $this->queries->visibleTo($query, $user);

        return $query->exists() ? Agreement::find($id) : null;
    }
}
