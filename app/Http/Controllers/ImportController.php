<?php

namespace App\Http\Controllers;

use App\Models\Agreement;
use App\Models\Department;
use App\Services\AgreementAccessService;
use App\Services\DraftingReviewService;
use App\Services\XlsxImportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;

class ImportController extends Controller
{
    public function __construct(
        private AgreementAccessService $access,
        private DraftingReviewService $drafting
    ) {
    }

    public function index(Request $request)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $user = current_user();
        if (is_drafting_review($user)) {
            set_flash('error', 'Access denied. Excel Import is not available for Drafting / Review exclusive accounts.');
            return redirect()->route('agreements.index');
        }

        $uId = (int) $user['id'];
        $uCode = strtoupper((string) $user['kode_singkatan']);
        $allowedDepts = get_user_allowed_departments($user);

        if ($request->isMethod('get') && $request->filled('download_template')) {
            $tplType = strtoupper(trim((string) $request->query('download_template', 'ALL')));
            if (!in_array($tplType, ['ALL', 'COOPERATION', 'COMPANY', 'PRINCIPAL', 'DRAFTING_REVIEW'], true)) {
                $tplType = 'ALL';
            }
            $logoPath = public_path('assets/img/logo_medquest.png');
            $xlsxBytes = XlsxImportService::generateTemplateXlsx($tplType, $uCode, $logoPath);

            return response($xlsxBytes, 200, [
                'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="Medquest_Import_Template_' . $tplType . '.xlsx"',
                'Cache-Control'       => 'no-store, no-cache, must-revalidate',
            ]);
        }

        $allDepts = Department::orderBy('id', 'asc')->get()->map->toArray()->all();
        if (is_superadmin() || in_array('ALL', $allowedDepts, true)) {
            $importDepts = $allDepts;
        } else {
            $importDepts = array_values(array_filter(
                $allDepts,
                fn ($d) => in_array(strtoupper((string) ($d['kode_dept'] ?? '')), $allowedDepts, true)
            ));
        }

        $defaultImportDept = (!empty($user['departemen_default']) && strtoupper((string) $user['departemen_default']) !== 'ALL')
            ? strtoupper((string) $user['departemen_default'])
            : (!empty($importDepts) ? strtoupper((string) $importDepts[0]['kode_dept']) : 'LAC');

        if ($request->isMethod('post')) {
            return $this->handlePost($request, $uId, $uCode, $allowedDepts, $defaultImportDept);
        }

        $preview = session('medquest_import_preview', []);

        return Inertia::render('Import/Index', compact('importDepts', 'defaultImportDept', 'preview'));
    }

    public function preview(Request $request)
    {
        if (!Auth::check()) return redirect()->route('login');
        $user = current_user();
        $uId = (int) $user['id'];
        $uCode = strtoupper((string) $user['kode_singkatan']);
        $allowedDepts = get_user_allowed_departments($user);
        $defaultImportDept = $this->defaultDept($user, $allowedDepts);
        return $this->handlePost($request, $uId, $uCode, $allowedDepts, $defaultImportDept);
    }

    public function confirm(Request $request)
    {
        $request->merge(['action' => 'confirm_import']);
        return $this->preview($request);
    }

    public function clearPreview()
    {
        if (!Auth::check()) return redirect()->route('login');
        session()->forget('medquest_import_preview');
        return redirect()->route('import.index');
    }

    private function defaultDept(array $user, array $allowedDepts): string
    {
        $allDepts = Department::orderBy('id', 'asc')->get()->map->toArray()->all();
        $importDepts = (is_superadmin() || in_array('ALL', $allowedDepts, true))
            ? $allDepts
            : array_values(array_filter($allDepts, fn ($d) => in_array(strtoupper((string) ($d['kode_dept'] ?? '')), $allowedDepts, true)));
        return (!empty($user['departemen_default']) && strtoupper((string) $user['departemen_default']) !== 'ALL')
            ? strtoupper((string) $user['departemen_default'])
            : (!empty($importDepts) ? strtoupper((string) $importDepts[0]['kode_dept']) : 'LAC');
    }

    private function handlePost(Request $request, int $uId, string $uCode, array $allowedDepts, string $defaultImportDept)
    {
        $action = (string) $request->input('action', 'preview');

        if ($action === 'clear_preview') {
            session()->forget('medquest_import_preview');
            return redirect()->route('import.index');
        }

        if ($action === 'preview') {
            if (!$request->hasFile('excel_file') || !$request->file('excel_file')->isValid()) {
                set_flash('error', 'Please select a valid Excel (.xlsx) or CSV (.csv) file to upload.');
                return redirect()->route('import.index');
            }

            $file = $request->file('excel_file');
            $docTypeMode = strtoupper(trim((string) $request->input('doc_type_mode', 'AUTO')));
            $defaultDept = strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', trim((string) $request->input('default_dept', $defaultImportDept)))) ?: $defaultImportDept;
            if (!is_superadmin() && !in_array('ALL', $allowedDepts, true) && !in_array($defaultDept, $allowedDepts, true)) {
                $defaultDept = $defaultImportDept;
            }
            $statusMode = strtoupper(trim((string) $request->input('status_mode', 'AUTO')));

            $parsed = XlsxImportService::parseFile(
                $file->getRealPath(),
                $file->getClientOriginalName(),
                $docTypeMode,
                $defaultDept,
                $statusMode,
                $uCode
            );

            if (empty($parsed['ok'])) {
                set_flash('error', e($parsed['error'] ?? 'Failed to read Excel file.'));
                return redirect()->route('import.index');
            }

            $existingQuery = DB::table('agreements')->select('id', 'doc_type', 'department', 'document_number', 'document_title', 'customer');
            $this->access->applyScope($existingQuery);
            $existingRows = $existingQuery->get();

            $dupByDocNo = [];
            $dupByTitle = [];
            foreach ($existingRows as $ex) {
                $exType = strtoupper(trim((string) ($ex->doc_type ?: 'COOPERATION')));
                $exDept = strtoupper(trim((string) ($ex->department ?: '')));
                $exNo = strtoupper(trim((string) ($ex->document_number ?: '')));
                $exTitle = strtoupper(trim((string) ($ex->document_title ?: $ex->customer ?: '')));
                if ($exNo !== '' && $exNo !== 'N/A') {
                    $dupByDocNo[$exType . '|' . $exDept . '|' . $exNo] = (int) $ex->id;
                }
                if ($exTitle !== '') {
                    $dupByTitle[$exType . '|' . $exDept . '|' . $exTitle] = (int) $ex->id;
                }
            }

            $rowsWithFlags = [];
            foreach ($parsed['rows'] as $row) {
                if (!is_superadmin() && !in_array('ALL', $allowedDepts, true) && !in_array($row['department'], $allowedDepts, true)) {
                    $row['department'] = $defaultDept;
                }
                $rKeyNo = $row['doc_type'] . '|' . $row['department'] . '|' . strtoupper(trim((string) $row['document_number']));
                $rTitleKey = $row['doc_type'] . '|' . $row['department'] . '|' . strtoupper(trim((string) ($row['document_title'] ?: $row['customer'])));
                $row['duplicate_id'] = $dupByDocNo[$rKeyNo] ?? ($dupByTitle[$rTitleKey] ?? null);
                $rowsWithFlags[] = $row;
            }

            session()->put('medquest_import_preview', [
                'filename' => $file->getClientOriginalName(),
                'rows'     => $rowsWithFlags,
                'skipped'  => $parsed['skipped'] ?? [],
                'summary'  => $parsed['summary'] ?? [],
                'options'  => [
                    'doc_type_mode' => $docTypeMode,
                    'default_dept'  => $defaultDept,
                    'status_mode'   => $statusMode,
                ],
            ]);

            set_flash('success', 'Parsed <strong>' . count($rowsWithFlags) . '</strong> document(s) from Excel. Review the auto-detected deadlines &amp; statuses below, then click <strong>Confirm &amp; Import</strong>.');
            return redirect()->route('import.index');
        }

        if ($action === 'confirm_import') {
            $preview = session('medquest_import_preview');
            if (empty($preview) || empty($preview['rows'])) {
                set_flash('error', 'Import preview session expired or is empty. Please upload the Excel file again.');
                return redirect()->route('import.index');
            }

            $selectedIndices = array_map('intval', (array) $request->input('selected_rows', []));
            if (empty($selectedIndices)) {
                set_flash('error', 'No rows selected for import. Please check at least one row.');
                return redirect()->route('import.index');
            }

            $overrideTypes = (array) $request->input('row_doc_type', []);
            $overrideDepts = (array) $request->input('row_department', []);
            $overrideCompanies = (array) $request->input('row_company', []);
            $overrideStatuses = (array) $request->input('row_status', []);
            $dupMode = strtolower(trim((string) $request->input('duplicate_mode', 'skip')));
            if (!in_array($dupMode, ['skip', 'update', 'insert'], true)) {
                $dupMode = 'skip';
            }

            $nextOrderByType = [
                'COOPERATION'     => (int) (Agreement::where('doc_type', 'COOPERATION')->orWhereNull('doc_type')->max('no_urut_dokumen') ?? 730),
                'COMPANY'         => (int) (Agreement::where('doc_type', 'COMPANY')->max('no_urut_dokumen') ?? 184),
                'PRINCIPAL'       => (int) (Agreement::where('doc_type', 'PRINCIPAL')->max('no_urut_dokumen') ?? 0),
                'DRAFTING_REVIEW' => (int) (Agreement::where('doc_type', 'DRAFTING_REVIEW')->max('no_urut_dokumen') ?? 0),
            ];

            $importedCount = 0;
            $updatedCount = 0;
            $skippedCount = 0;
            $importFileLabel = (string) ($preview['filename'] ?? 'Excel Import');

            DB::transaction(function () use (
                $preview, $selectedIndices, $overrideTypes, $overrideDepts, $overrideCompanies, $overrideStatuses,
                $dupMode, &$nextOrderByType, &$importedCount, &$updatedCount, &$skippedCount,
                $uId, $uCode, $allowedDepts, $defaultImportDept, $importFileLabel
            ) {
                foreach ($selectedIndices as $idx) {
                    if (!isset($preview['rows'][$idx])) continue;
                    $row = $preview['rows'][$idx];

                    $docType = strtoupper(trim((string) ($overrideTypes[$idx] ?? $row['doc_type'] ?? 'COOPERATION')));
                    if (!in_array($docType, ['COOPERATION', 'COMPANY', 'PRINCIPAL', 'DRAFTING_REVIEW'], true)) $docType = 'COOPERATION';

                    $department = strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', trim((string) ($overrideDepts[$idx] ?? $row['department'] ?? $defaultImportDept)))) ?: $defaultImportDept;
                    if (!is_superadmin() && !in_array('ALL', $allowedDepts, true) && !in_array($department, $allowedDepts, true)) {
                        $department = $defaultImportDept;
                    }
                    if (is_superadmin() && $department !== '' && $department !== 'ALL') {
                        Department::firstOrCreate(['kode_dept' => $department], ['nama_dept' => $department . ' Division']);
                    }

                    $companyName = trim((string) ($overrideCompanies[$idx] ?? $row['company_name'] ?? 'Medquest Jaya Global'));
                    if ($companyName === '') $companyName = 'Medquest Jaya Global';

                    $statusProses = strtoupper(trim((string) ($overrideStatuses[$idx] ?? $row['status_proses'] ?? 'PENGAJUAN')));
                    if (!in_array($statusProses, ['PENGAJUAN', 'BERJALAN', 'SELESAI', 'CANCELED'], true)) $statusProses = 'PENGAJUAN';
                    $tanggalSelesai = ($statusProses === 'SELESAI') ? ($row['tanggal_selesai'] ?: date('Y-m-d')) : null;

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
                        if ($customer === '') $customer = $docTitle ?: ($issuedBy ?: 'Customer');
                        if ($productDesc === '') $productDesc = $docTitle ?: 'Cooperation Agreement';
                    }

                    $dupModel = null;
                    if ($dupMode !== 'insert') {
                        if (!empty($row['duplicate_id'])) $dupModel = Agreement::find((int) $row['duplicate_id']);
                        if (!$dupModel && strtoupper(trim((string) $row['document_number'])) !== '' && strtoupper(trim((string) $row['document_number'])) !== 'N/A') {
                            $dupModel = Agreement::where('doc_type', $docType)
                                ->where('department', $department)
                                ->where('document_number', $row['document_number'])
                                ->first();
                        }
                    }

                    if ($dupModel) {
                        if ($dupMode === 'skip') { $skippedCount++; continue; }
                        $dupUpdate = [
                            'status_proses' => $statusProses,
                            'tanggal_selesai' => $tanggalSelesai,
                            'company_name' => $companyName,
                            'document_title' => $docTitle,
                            'issued_by' => $issuedBy,
                            'principal_name' => $principalName,
                            'customer' => $customer,
                            'product_description' => $productDesc,
                            'form_of_agreement' => $row['form_of_agreement'] ?? null,
                            'requested_date' => $row['requested_date'] ?? null,
                            'sent_to_applicant_1' => $row['sent_to_applicant_1'] ?? null,
                            'receiving_customer_review_1' => $row['receiving_customer_review_1'] ?? null,
                            'sent_to_applicant_2' => $row['sent_to_applicant_2'] ?? null,
                            'receiving_customer_review_2' => $row['receiving_customer_review_2'] ?? null,
                            'first_draft_approved_date' => $row['first_draft_approved_date'] ?? null,
                            'signed_by_mjg_date' => $row['signed_by_mjg_date'] ?? null,
                            'sent_to_applicant_final_date' => $row['sent_to_applicant_final_date'] ?? null,
                            'original_document_date' => $row['original_document_date'] ?? null,
                            'serial_number' => $row['serial_number'] ?: 'N/A',
                            'effective_date' => $row['effective_date'],
                            'effective_date_na' => (int) ($row['effective_date_na'] ?? 0),
                            'expiry_date' => $row['expiry_date'],
                            'expiry_date_na' => (int) ($row['expiry_date_na'] ?? 0),
                            'note' => $row['note'] ?: 'N/A',
                        ];
                        if ($row['expiry_date'] !== $dupModel->expiry_date) {
                            $dupUpdate['notif_h90_sent_at'] = null;
                            $dupUpdate['notif_h60_sent_at'] = null;
                            $dupUpdate['notif_h30_sent_at'] = null;
                            $dupUpdate['notif_h14_sent_at'] = null;
                            $dupUpdate['notif_h7_sent_at'] = null;
                            $dupUpdate['notif_h3_sent_at'] = null;
                            $dupUpdate['notif_h1_sent_at'] = null;
                            if (Schema::hasColumn('agreements', 'notif_h0_sent_at')) $dupUpdate['notif_h0_sent_at'] = null;
                        }
                        $dupModel->update($dupUpdate);
                        $this->drafting->logHistory($dupModel->id, $uId, $uCode, date('Y-m-d'), 'Updated via Excel Import (' . $importFileLabel . ')', 'EDIT');
                        $updatedCount++;
                        continue;
                    }

                    if (!empty($row['no_urut_dokumen'])) {
                        $seqNo = (int) $row['no_urut_dokumen'];
                        if ($seqNo > $nextOrderByType[$docType]) $nextOrderByType[$docType] = $seqNo;
                    } else {
                        $nextOrderByType[$docType]++;
                        $seqNo = $nextOrderByType[$docType];
                    }

                    $createdAgr = Agreement::create([
                        'doc_type' => $docType,
                        'status_proses' => $statusProses,
                        'tanggal_selesai' => $tanggalSelesai,
                        'no_urut_dokumen' => $seqNo,
                        'department' => $department,
                        'company_name' => $companyName,
                        'document_title' => $docTitle,
                        'document_number' => ($docType === 'DRAFTING_REVIEW') ? ($row['document_number'] ?? '') : ($row['document_number'] ?: 'N/A'),
                        'issued_by' => $issuedBy,
                        'principal_name' => $principalName,
                        'customer' => $customer,
                        'product_description' => $productDesc,
                        'form_of_agreement' => $row['form_of_agreement'] ?? null,
                        'requested_date' => $row['requested_date'] ?? null,
                        'sent_to_applicant_1' => $row['sent_to_applicant_1'] ?? null,
                        'receiving_customer_review_1' => $row['receiving_customer_review_1'] ?? null,
                        'sent_to_applicant_2' => $row['sent_to_applicant_2'] ?? null,
                        'receiving_customer_review_2' => $row['receiving_customer_review_2'] ?? null,
                        'first_draft_approved_date' => $row['first_draft_approved_date'] ?? null,
                        'signed_by_mjg_date' => $row['signed_by_mjg_date'] ?? null,
                        'sent_to_applicant_final_date' => $row['sent_to_applicant_final_date'] ?? null,
                        'original_document_date' => $row['original_document_date'] ?? null,
                        'serial_number' => $row['serial_number'] ?: 'N/A',
                        'effective_date' => $row['effective_date'],
                        'effective_date_na' => (int) ($row['effective_date_na'] ?? 0),
                        'expiry_date' => $row['expiry_date'],
                        'expiry_date_na' => (int) ($row['expiry_date_na'] ?? 0),
                        'note' => $row['note'] ?: 'N/A',
                        'created_by_user_id' => $uId,
                        'created_by_code' => $row['created_by_code'] ?: $uCode,
                        'created_by_log' => $row['created_by_log'] ?: format_created_by_stamp($uCode, date('Y-m-d')),
                    ]);

                    $this->drafting->logHistory($createdAgr->id, $uId, $uCode, date('Y-m-d'), 'Imported from Excel (' . $importFileLabel . ') | ' . ($row['status_reason'] ?? ''), 'CREATE');
                    $importedCount++;
                }
            });

            session()->forget('medquest_import_preview');
            set_flash(
                'success',
                "Excel import completed: <strong>{$importedCount}</strong> document(s) added"
                . ($updatedCount > 0 ? ", <strong>{$updatedCount}</strong> updated" : '')
                . ($skippedCount > 0 ? ", <strong>{$skippedCount}</strong> duplicate(s) skipped" : '')
                . '.'
            );
            return redirect()->route('agreements.index');
        }

        return redirect()->route('import.index');
    }
}
