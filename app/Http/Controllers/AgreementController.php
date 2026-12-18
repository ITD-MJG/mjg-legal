<?php

namespace App\Http\Controllers;

use App\Models\Agreement;
use App\Models\AgreementHistory;
use App\Models\Department;
use App\Models\EmailNotification;
use App\Services\AgreementAccessService;
use App\Services\AgreementQueryService;
use App\Services\DraftingReviewService;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;

class AgreementController extends Controller
{
    public function __construct(
        private AgreementQueryService $queries,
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
        $uId = (int) $user['id'];
        $uCode = strtoupper($user['kode_singkatan']);

        try {
            NotificationService::runAutoExpiryNotifications();
        } catch (\Throwable $e) {
        }

        if ($request->isMethod('post')) {
            return $this->legacyAction($request);
        }

        $filtered = $this->queries->queryFilteredAgreements($request);
        extract($filtered);

        $currentPage = max(1, (int) $request->query('p', 1));
        $perPage = 15;
        $statTotal = count($allMatchingAgreements);
        $statSafe = $statDeadline = $statUrgent = $statExpired = 0;
        foreach ($allMatchingAgreements as $row) {
            if (!empty($row['expiry_date_na']) || empty($row['expiry_date'])) {
                $statSafe++;
                continue;
            }
            $d = get_days_until_expiry($row['expiry_date']);
            if ($d < 0) {
                $statExpired++;
            } else {
                $statSafe++;
                if ($d <= 90) $statDeadline++;
                if ($d <= 14) $statUrgent++;
            }
        }
        $pctSafe = $statTotal > 0 ? round(($statSafe / $statTotal) * 100) : 0;
        $pctDeadline = $statTotal > 0 ? round(($statDeadline / $statTotal) * 100) : 0;
        $pctUrgent = $statTotal > 0 ? round(($statUrgent / $statTotal) * 100) : 0;
        $pctExpired = $statTotal > 0 ? round(($statExpired / $statTotal) * 100) : 0;

        $totalPages = max(1, (int) ceil($statTotal / $perPage));
        $currentPage = max(1, min($currentPage, $totalPages));
        $offset = ($currentPage - 1) * $perPage;
        $agreements = array_slice($allMatchingAgreements, $offset, $perPage);

        $drMeta = $this->drafting->getDraftingDocMapAndSuggestions($agreements);
        $draftingParentMap = $drMeta['doc_map'];
        $suggestedChildDocNos = $drMeta['suggestions'];

        $departments = Department::orderBy('id', 'asc')->get()->map->toArray()->all();

        return Inertia::render('Agreements/Index', [
            'filters' => [
                'selectedDept' => $selectedDept,
                'selectedCompany' => $selectedCompany,
                'companyOptions' => $companyOptions,
                'selectedStatus' => $selectedStatus,
                'selectedDocType' => $selectedDocType,
                'selectedProses' => $selectedProses,
                'pendingDocNoOnly' => $pendingDocNoOnly,
                'selectedDateField' => $selectedDateField,
                'dateFrom' => $dateFrom,
                'dateTo' => $dateTo,
                'searchQuery' => $searchQuery,
                'selectedSort' => $selectedSort,
            ],
            'counts' => [
                'countProsesAll' => $countProsesAll,
                'countPengajuan' => $countPengajuan,
                'countBerjalan' => $countBerjalan,
                'countSelesai' => $countSelesai,
                'countCanceled' => $countCanceled,
            ],
            'stats' => [
                'statTotal' => $statTotal,
                'statSafe' => $statSafe,
                'statDeadline' => $statDeadline,
                'statUrgent' => $statUrgent,
                'statExpired' => $statExpired,
                'pctSafe' => $pctSafe,
                'pctDeadline' => $pctDeadline,
                'pctUrgent' => $pctUrgent,
                'pctExpired' => $pctExpired,
            ],
            'agreements' => $this->presentRows($agreements, $draftingParentMap, $suggestedChildDocNos, $uCode),
            'draftingParentMap' => $draftingParentMap,
            'suggestedChildDocNos' => $suggestedChildDocNos,
            'departments' => $departments,
            'pagination' => [
                'currentPage' => $currentPage,
                'perPage' => $perPage,
                'totalPages' => $totalPages,
                'total' => $statTotal,
            ],
        ]);
    }

    private function presentRows(array $rows, array $docMap, array $suggestions, string $uCode): array
    {
        return array_map(function ($row) use ($docMap, $suggestions, $uCode) {
            $isNa = !empty($row['expiry_date_na']) || empty($row['expiry_date']);
            $expInfo = get_expiry_info($row['expiry_date'] ?? null, $isNa);
            $process = $row['status_proses'] ?? 'PENGAJUAN';
            $statusMeta = get_process_status_meta($process);
            $typeMeta = get_doc_type_meta($row['doc_type'] ?? 'COOPERATION');
            $rowClass = '';
            if (strtoupper((string) ($row['doc_type'] ?? '')) === 'DRAFTING_REVIEW' && strtoupper((string) $process) === 'CANCELED') {
                $rowClass = 'row-canceled';
            } elseif (strtoupper((string) $process) === 'SELESAI') {
                $rowClass = 'row-completed';
            } elseif ($expInfo['status'] === 'expired') {
                $rowClass = 'row-expired';
            } elseif ($expInfo['status'] === 'warning') {
                $rowClass = 'row-warning';
            } elseif ($expInfo['status'] === 'active') {
                $rowClass = 'row-active';
            }
            $row['expiry_info'] = $expInfo;
            $row['status_meta'] = $statusMeta;
            $row['type_meta'] = $typeMeta;
            $row['row_class'] = $rowClass;
            $row['effective_formatted'] = format_date_medquest($row['effective_date'] ?? null, !empty($row['effective_date_na']));
            $row['expiry_formatted'] = format_date_medquest($row['expiry_date'] ?? null, $isNa);
            $row['status_label'] = $statusMeta['label'];
            $row['status_badge_class'] = $statusMeta['badge_class'] ?? '';
            $row['parent_doc'] = !empty($row['parent_agreement_id']) ? ($docMap[(int) $row['parent_agreement_id']] ?? null) : null;
            $row['suggested_child_doc_no'] = $suggestions[(int) ($row['id'] ?? 0)] ?? null;
            $row['is_canceled'] = strtoupper((string) $process) === 'CANCELED';
            $row['updated_by_me'] = isset($row['created_by_code']) && strtoupper((string) $row['created_by_code']) === $uCode;
            return $row;
        }, $rows);
    }

    private function legacyAction(Request $request)
    {
        $action = (string) $request->input('action', '');
        return match ($action) {
            'add_note' => $this->addNote($request),
            'delete' => $this->destroy($request),
            'bulk_delete' => $this->bulkDelete($request),
            'update_process_status' => $this->updateProcessStatus($request),
            'update_drafting_dates' => $this->updateDraftingDates($request),
            'fill_document_number' => $this->fillDocumentNumber($request),
            'add_department' => $this->addDepartment($request),
            default => redirect()->route('agreements.index'),
        };
    }

    public function create(Request $request)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $user = current_user();
        $allowedDocTypes = get_allowed_doc_types($user);
        $departments = Department::orderBy('id', 'asc')->get()->map->toArray()->all();

        $maxCoop = (int) (Agreement::where('doc_type', 'COOPERATION')->orWhereNull('doc_type')->max('no_urut_dokumen') ?? 730);
        $maxComp = (int) (Agreement::where('doc_type', 'COMPANY')->max('no_urut_dokumen') ?? 184);
        $maxPrin = (int) (Agreement::where('doc_type', 'PRINCIPAL')->max('no_urut_dokumen') ?? 0);
        $maxDr = (int) (Agreement::where('doc_type', 'DRAFTING_REVIEW')->max('no_urut_dokumen') ?? 0);
        $allNextNums = [
            'COOPERATION' => $maxCoop + 1,
            'COMPANY' => $maxComp + 1,
            'PRINCIPAL' => $maxPrin + 1,
            'DRAFTING_REVIEW' => $maxDr + 1,
        ];
        $nextNums = array_intersect_key($allNextNums, array_flip($allowedDocTypes));
        $defaultDocType = $allowedDocTypes[0] ?? 'COOPERATION';
        $selectedDocType = strtoupper(trim((string) ($request->query('doc_type') ?? $defaultDocType)));
        if (!in_array($selectedDocType, $allowedDocTypes, true)) {
            $selectedDocType = $defaultDocType;
        }
        $defaultDept = ($selectedDocType === 'COOPERATION') ? 'MHO' : 'LAC';
        $preselectedDept = strtoupper(trim((string) ($request->query('dept') ?? ($user['departemen_default'] !== 'ALL' ? $user['departemen_default'] : $defaultDept))));
        $draftingParents = in_array('DRAFTING_REVIEW', $allowedDocTypes, true) ? $this->drafting->getDraftingParentOptions() : [];
        $companyOptions = get_medquest_companies();

        return Inertia::render('Agreements/Create', compact(
            'departments',
            'nextNums',
            'selectedDocType',
            'preselectedDept',
            'draftingParents',
            'allowedDocTypes',
            'companyOptions'
        ));
    }

    public function store(Request $request)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $user = current_user();
        $allowedDocTypes = get_allowed_doc_types($user);
        $maxCoop = (int) (Agreement::where('doc_type', 'COOPERATION')->orWhereNull('doc_type')->max('no_urut_dokumen') ?? 730);
        $maxComp = (int) (Agreement::where('doc_type', 'COMPANY')->max('no_urut_dokumen') ?? 184);
        $maxPrin = (int) (Agreement::where('doc_type', 'PRINCIPAL')->max('no_urut_dokumen') ?? 0);
        $maxDr = (int) (Agreement::where('doc_type', 'DRAFTING_REVIEW')->max('no_urut_dokumen') ?? 0);
        $allNextNums = [
            'COOPERATION' => $maxCoop + 1,
            'COMPANY' => $maxComp + 1,
            'PRINCIPAL' => $maxPrin + 1,
            'DRAFTING_REVIEW' => $maxDr + 1,
        ];
        $nextNums = array_intersect_key($allNextNums, array_flip($allowedDocTypes));
        $defaultDocType = $allowedDocTypes[0] ?? 'COOPERATION';
        $selectedDocType = strtoupper(trim((string) ($request->query('doc_type') ?? $request->input('doc_type', $defaultDocType))));
        if (!in_array($selectedDocType, $allowedDocTypes, true)) {
            $selectedDocType = $defaultDocType;
        }

        $doc_type = strtoupper(trim((string) $request->input('doc_type', $defaultDocType)));
        if (!in_array($doc_type, $allowedDocTypes, true)) {
            set_flash('error', 'Access denied. You do not have permission to input that document type.');
            return redirect()->route('agreements.create');
        }

        $department = strtoupper(trim((string) $request->input('department', 'LAC')));
        $custom_dept = strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', trim((string) $request->input('custom_dept', ''))));
        if ($department === 'OTHER' && $custom_dept !== '' && is_superadmin()) {
            $department = $custom_dept;
            Department::firstOrCreate(['kode_dept' => $department], ['nama_dept' => $department . ' Division']);
        }

        $no_urut_dokumen = $request->filled('no_urut_dokumen') ? (int) $request->input('no_urut_dokumen') : ($nextNums[$doc_type] ?? 1);
        $rawDocNumber = trim((string) $request->input('document_number', ''));
        $document_number = $doc_type === 'DRAFTING_REVIEW' ? (is_superadmin() ? $rawDocNumber : '') : ($rawDocNumber ?: 'N/A');
        $document_title = trim((string) $request->input('document_title', ''));
        $company_name = trim((string) $request->input('company_name', ''));
        if ($company_name === 'OTHER') {
            $company_name = trim((string) $request->input('custom_company', ''));
        }
        $issued_by = trim((string) $request->input('issued_by', ''));
        $principal_name = trim((string) $request->input('principal_name', ''));
        $customer = trim((string) $request->input('customer', ''));
        $product_description = trim((string) $request->input('product_description', ''));
        $serial_number = trim((string) $request->input('serial_number', '')) ?: 'N/A';

        $draftingPayload = [
            'parent_agreement_id' => null,
            'form_of_agreement' => null,
            'requested_date' => null,
            'review_sent_1' => null,
            'review_received_1' => null,
            'review_sent_2' => null,
            'review_received_2' => null,
            'approval_print_date' => null,
            'approval_signed_mjg_date' => null,
            'approval_sent_date' => null,
            'archived_lac_date' => null,
        ];
        $invalidDraftingDate = false;

        if ($doc_type === 'COMPANY') {
            $customer = $issued_by !== '' ? $issued_by : 'Original Company Document';
            $product_description = $document_title;
        } elseif ($doc_type === 'PRINCIPAL') {
            $customer = $principal_name !== '' ? $principal_name : $issued_by;
            $product_description = $document_title;
        } elseif ($doc_type === 'DRAFTING_REVIEW') {
            $extracted = $this->drafting->extractDraftingReviewPayload($request);
            $draftingPayload = $extracted['data'];
            $draftingPayload['parent_agreement_id'] = $this->drafting->resolveValidatedParentId($request);
            $invalidDraftingDate = $extracted['invalid'];
        }

        if ($doc_type === 'DRAFTING_REVIEW') {
            $effective_date_na = 1;
            $effective_date = null;
            $invalidEffDate = false;
            $expiry_date_na = 1;
            $expiry_date = null;
            $invalidExpDate = false;
        } else {
            $effective_date_na = $request->has('effective_date_na') ? 1 : 0;
            $effective_date = $effective_date_na ? null : parse_date_medquest((string) $request->input('effective_date', ''));
            $invalidEffDate = (!$effective_date_na && $request->filled('effective_date') && $effective_date === null);
            if ($effective_date === null && !$invalidEffDate) $effective_date_na = 1;

            $expiry_date_na = $request->has('expiry_date_na') ? 1 : 0;
            $expiry_date = $expiry_date_na ? null : parse_date_medquest((string) $request->input('expiry_date', ''));
            $invalidExpDate = (!$expiry_date_na && $request->filled('expiry_date') && $expiry_date === null);
            if ($expiry_date === null && !$invalidExpDate) $expiry_date_na = 1;
        }

        $tanggal_input = parse_date_medquest((string) $request->input('tanggal_input', '')) ?? date('Y-m-d');
        $raw_note = trim((string) $request->input('note', ''));
        $prefix_date_note = $request->has('prefix_date_note');

        $errorMsg = '';
        if ($invalidEffDate || $invalidExpDate || $invalidDraftingDate) {
            $errorMsg = 'Invalid date format. Please use dd/mm/yyyy.';
        } elseif ($doc_type === 'COOPERATION') {
            if ($document_number === '' || $customer === '' || $product_description === '' || (!$expiry_date_na && !$expiry_date)) {
                $errorMsg = 'For Log of Cooperation Agreement, please complete Document Number, Customer, Product Description, and Expiry Date.';
            }
        } elseif ($doc_type === 'COMPANY') {
            if ($document_title === '' || $issued_by === '') {
                $errorMsg = 'For Original Company Document, please complete Document Title and Issued By.';
            }
        } elseif ($doc_type === 'PRINCIPAL') {
            if ($document_title === '' || $issued_by === '' || $principal_name === '') {
                $errorMsg = 'For Log of Principal Document, please complete Document Title, Issued By, and Principal.';
            }
        } elseif ($doc_type === 'DRAFTING_REVIEW') {
            if ($customer === '' || $product_description === '') {
                $errorMsg = 'For Log of Requested Drafting or Review, please complete For (Customer Name) and Product.';
            }
        }

        if ($errorMsg !== '') {
            set_flash('error', $errorMsg);
            return redirect()->back();
        }

        if ($raw_note === '' || strtoupper($raw_note) === 'N/A') {
            $finalNote = 'N/A';
        } elseif ($prefix_date_note) {
            $finalNote = format_date_medquest($tanggal_input, false) . " :\n" . $raw_note;
        } else {
            $finalNote = $raw_note;
        }

        $createdByStamp = format_created_by_stamp($user['kode_singkatan'], $tanggal_input);
        $status_proses = strtoupper(trim((string) $request->input('status_proses', 'PENGAJUAN')));
        $allowedCreateStatuses = $doc_type === 'DRAFTING_REVIEW' ? ['PENGAJUAN', 'BERJALAN', 'SELESAI', 'CANCELED'] : ['PENGAJUAN', 'BERJALAN', 'SELESAI'];
        if (!in_array($status_proses, $allowedCreateStatuses, true)) $status_proses = 'PENGAJUAN';
        $tanggal_selesai = ($status_proses === 'SELESAI' && $request->filled('tanggal_selesai'))
            ? (parse_date_medquest((string) $request->input('tanggal_selesai')) ?? date('Y-m-d'))
            : ($status_proses === 'SELESAI' ? date('Y-m-d') : null);

        $newAgr = Agreement::create(array_merge([
            'doc_type' => $doc_type,
            'status_proses' => $status_proses,
            'tanggal_selesai' => $tanggal_selesai,
            'no_urut_dokumen' => $no_urut_dokumen,
            'department' => $department,
            'company_name' => $company_name ?: null,
            'document_title' => $document_title ?: null,
            'document_number' => $document_number,
            'issued_by' => $issued_by ?: null,
            'principal_name' => $principal_name ?: null,
            'customer' => $customer,
            'product_description' => $product_description,
            'serial_number' => $serial_number,
            'effective_date' => $effective_date,
            'effective_date_na' => $effective_date_na,
            'expiry_date' => $expiry_date,
            'expiry_date_na' => $expiry_date_na,
            'note' => $finalNote,
            'created_by_user_id' => $user['id'],
            'created_by_code' => $user['kode_singkatan'],
            'created_by_log' => $createdByStamp,
        ], $draftingPayload));

        if ($request->hasFile('file_dokumen') && $request->file('file_dokumen')->isValid()) {
            $file = $request->file('file_dokumen');
            $ext = strtolower($file->getClientOriginalExtension());
            $allowedExt = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx', 'xls', 'xlsx'];
            if (in_array($ext, $allowedExt, true)) {
                $uploadDir = public_path('assets/uploads');
                if (!is_dir($uploadDir)) @mkdir($uploadDir, 0775, true);
                $fileName = 'doc_' . $newAgr->id . '_' . time() . '.' . $ext;
                $file->move($uploadDir, $fileName);
                $newAgr->update(['file_attachment' => $fileName]);
            }
        }

        $historyNote = $raw_note ?: 'N/A';
        if ($doc_type === 'DRAFTING_REVIEW' && $document_number === '') {
            $historyNote = ($raw_note !== '' ? $raw_note . "\n" : '') . '[Submitted by ' . $user['kode_singkatan'] . ' — Menunggu pengisian Document Number oleh Bu Fajar (Superadmin)]';
        }

        AgreementHistory::create([
            'agreement_id' => $newAgr->id,
            'user_id' => $user['id'],
            'kode_singkatan' => $user['kode_singkatan'],
            'tanggal_input' => $tanggal_input,
            'catatan' => $historyNote,
            'aksi' => 'CREATE',
        ]);

        $extraMsg = '';
        if (!$expiry_date_na && $expiry_date && !in_array($status_proses, ['SELESAI', 'CANCELED'], true)) {
            try {
                $sisaDays = get_days_until_expiry($expiry_date);
                $dueStage = NotificationService::resolveDueMilestoneCode($sisaDays);
                if ($dueStage !== null) {
                    $disp = NotificationService::dispatchAgreementNotification($newAgr, $dueStage, false);
                    if (!empty($disp['success'])) {
                        $stageLabel = $dueStage === 'H-0' ? 'Hari H (H-0)' : $dueStage;
                        $extraMsg = ' Because the expiry date enters milestone <strong>' . e($stageLabel) . '</strong>, reminder email(s) were automatically dispatched to registered recipients.';
                    }
                }
            } catch (\Throwable $e) {
            }
        }

        $meta = get_doc_type_meta($doc_type);
        if ($doc_type === 'DRAFTING_REVIEW' && $document_number === '') {
            set_flash('success', "Document <strong>{$meta['title']}</strong> saved to department <strong>{$department}</strong> and forwarded to <strong>Bu Fajar (Superadmin)</strong> to fill the Document Number.");
        } else {
            set_flash('success', "Document <strong>{$meta['title']}</strong> was saved to department <strong>{$department}</strong> stamped Created By: <strong>{$createdByStamp}</strong>.{$extraMsg}");
        }

        return redirect()->route('agreements.index', ['dept' => $department, 'doc_type' => $doc_type]);
    }

    public function edit(Request $request, ?int $id = null)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }
        $id = $id ?? (int) $request->query('id', 0);
        $user = current_user();
        $agrQuery = Agreement::where('id', $id);
        $this->access->applyScope($agrQuery);
        $agrModel = $agrQuery->first();
        if (!$agrModel) {
            set_flash('error', 'Document record not found.');
            return redirect()->route('agreements.index');
        }
        $agr = $agrModel->toArray();
        $docType = strtoupper(trim((string) ($agr['doc_type'] ?? 'COOPERATION')));
        if (!can_access_doc_type($docType, $user)) {
            set_flash('error', 'Access denied. You do not have permission to edit this document type.');
            return redirect()->route('agreements.index');
        }
        $typeMeta = get_doc_type_meta($docType);
        $departments = Department::orderBy('id', 'asc')->get()->map->toArray()->all();
        $isExpNa = !empty($agr['expiry_date_na']) || empty($agr['expiry_date']);
        $draftingParents = ($docType === 'DRAFTING_REVIEW') ? $this->drafting->getDraftingParentOptions($id) : [];
        $suggestedChildDocNo = null;
        if ($docType === 'DRAFTING_REVIEW' && !empty($agr['parent_agreement_id'])) {
            $drMeta = $this->drafting->getDraftingDocMapAndSuggestions([$agr]);
            $suggestedChildDocNo = $drMeta['suggestions'][$id] ?? null;
        }
        $companyOptions = get_medquest_companies();
        $agr['effective_date_input'] = format_date_input_medquest($agr['effective_date'] ?? null);
        $agr['expiry_date_input'] = format_date_input_medquest($agr['expiry_date'] ?? null);
        $agr['tanggal_selesai_input'] = format_date_input_medquest($agr['tanggal_selesai'] ?? null);

        return Inertia::render('Agreements/Edit', [
            'id' => $id,
            'agr' => $agr,
            'docType' => $docType,
            'typeMeta' => $typeMeta,
            'departments' => $departments,
            'isExpNa' => $isExpNa,
            'draftingParents' => $draftingParents,
            'suggestedChildDocNo' => $suggestedChildDocNo,
            'allowedDocTypes' => get_allowed_doc_types($user),
            'companyOptions' => $companyOptions,
        ]);
    }

    public function update(Request $request, int $id)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }
        $user = current_user();
        $agrQuery = Agreement::where('id', $id);
        $this->access->applyScope($agrQuery);
        $agrModel = $agrQuery->first();
        if (!$agrModel) {
            set_flash('error', 'Document record not found.');
            return redirect()->route('agreements.index');
        }
        $agr = $agrModel->toArray();
        $userCode = strtoupper($user['kode_singkatan']);
        $docType = strtoupper(trim((string) ($agr['doc_type'] ?? 'COOPERATION')));
        if (!can_access_doc_type($docType, $user)) {
            set_flash('error', 'Access denied. You do not have permission to edit this document type.');
            return redirect()->route('agreements.index');
        }

        $department = strtoupper(trim((string) $request->input('department', $agr['department'])));
        $no_urut_dokumen = $request->filled('no_urut_dokumen') ? (int) $request->input('no_urut_dokumen') : $agr['no_urut_dokumen'];
        $rawDocNumber = trim((string) $request->input('document_number', ''));
        $document_number = $docType === 'DRAFTING_REVIEW'
            ? (is_superadmin() ? $rawDocNumber : (string) ($agr['document_number'] ?? ''))
            : ($rawDocNumber ?: 'N/A');
        $document_title = trim((string) $request->input('document_title', $agr['document_title'] ?? ''));
        $company_name = trim((string) $request->input('company_name', $agr['company_name'] ?? ''));
        if ($company_name === 'OTHER') $company_name = trim((string) $request->input('custom_company', ''));
        $issued_by = trim((string) $request->input('issued_by', $agr['issued_by'] ?? ''));
        $principal_name = trim((string) $request->input('principal_name', $agr['principal_name'] ?? ''));
        $customer = trim((string) $request->input('customer', $agr['customer'] ?? ''));
        $product_description = trim((string) $request->input('product_description', $agr['product_description'] ?? ''));
        $serial_number = trim((string) $request->input('serial_number', '')) ?: 'N/A';

        $draftingPayload = [];
        if ($docType === 'COMPANY') {
            $customer = $issued_by !== '' ? $issued_by : 'Original Company Document';
            $product_description = $document_title;
        } elseif ($docType === 'PRINCIPAL') {
            $customer = $principal_name !== '' ? $principal_name : $issued_by;
            $product_description = $document_title;
        } elseif ($docType === 'DRAFTING_REVIEW') {
            if ($customer === '' || $product_description === '') {
                set_flash('error', 'For Log of Requested Drafting or Review, please complete For (Customer Name) and Product.');
                return redirect()->back();
            }
            $extracted = $this->drafting->extractDraftingReviewPayload($request);
            if ($extracted['invalid']) {
                set_flash('error', 'Invalid date format in Review / Approval / Archive dates. Please use dd/mm/yyyy.');
                return redirect()->back();
            }
            $draftingPayload = $extracted['data'];
            $draftingPayload['parent_agreement_id'] = $this->drafting->resolveValidatedParentId($request, $id);
        }

        if ($docType === 'DRAFTING_REVIEW') {
            $effective_date_na = 1;
            $effective_date = null;
            $expiry_date_na = 1;
            $expiry_date = null;
        } else {
            $effective_date_na = $request->has('effective_date_na') ? 1 : 0;
            $effective_date = $effective_date_na ? null : parse_date_medquest((string) $request->input('effective_date', ''));
            if (!$effective_date_na && $request->filled('effective_date') && $effective_date === null) {
                set_flash('error', 'Invalid Effective Date format. Please use dd/mm/yyyy.');
                return redirect()->back();
            }
            if ($effective_date === null) $effective_date_na = 1;

            $expiry_date_na = $request->has('expiry_date_na') ? 1 : 0;
            $expiry_date = $expiry_date_na ? null : parse_date_medquest((string) $request->input('expiry_date', ''));
            if (!$expiry_date_na && $request->filled('expiry_date') && $expiry_date === null) {
                set_flash('error', 'Invalid Expiry Date format. Please use dd/mm/yyyy.');
                return redirect()->back();
            }
            if ($expiry_date === null) $expiry_date_na = 1;
        }

        $note = trim((string) $request->input('note', '')) ?: 'N/A';
        $created_by_log = trim((string) $request->input('created_by_log', $agr['created_by_log']));
        if ($request->has('append_my_stamp')) {
            $myStamp = format_created_by_stamp($user['kode_singkatan'], date('Y-m-d'));
            $lines = array_map('trim', explode("\n", $created_by_log));
            if (!in_array($myStamp, $lines, true)) $created_by_log = trim($created_by_log . "\n" . $myStamp);
        }

        $status_proses = strtoupper(trim((string) $request->input('status_proses', $agr['status_proses'] ?? 'PENGAJUAN')));
        $allowedEditStatuses = $docType === 'DRAFTING_REVIEW' ? ['PENGAJUAN', 'BERJALAN', 'SELESAI', 'CANCELED'] : ['PENGAJUAN', 'BERJALAN', 'SELESAI'];
        if (!in_array($status_proses, $allowedEditStatuses, true)) $status_proses = 'PENGAJUAN';
        $tanggal_selesai = ($status_proses === 'SELESAI' && $request->filled('tanggal_selesai'))
            ? (parse_date_medquest((string) $request->input('tanggal_selesai')) ?? ($agr['tanggal_selesai'] ?? date('Y-m-d')))
            : ($status_proses === 'SELESAI' ? ($agr['tanggal_selesai'] ?? date('Y-m-d')) : null);

        $updatePayload = array_merge([
            'status_proses' => $status_proses,
            'tanggal_selesai' => $tanggal_selesai,
            'no_urut_dokumen' => $no_urut_dokumen,
            'department' => $department,
            'company_name' => $company_name ?: null,
            'document_title' => $document_title ?: null,
            'document_number' => $document_number,
            'issued_by' => $issued_by ?: null,
            'principal_name' => $principal_name ?: null,
            'customer' => $customer,
            'product_description' => $product_description,
            'serial_number' => $serial_number,
            'effective_date' => $effective_date,
            'effective_date_na' => $effective_date_na,
            'expiry_date' => $expiry_date,
            'expiry_date_na' => $expiry_date_na,
            'note' => $note,
            'created_by_log' => $created_by_log,
        ], $draftingPayload);

        if ($expiry_date !== ($agr['expiry_date'] ?? null)) {
            $resetCols = [
                'notif_h90_sent_at' => null,
                'notif_h60_sent_at' => null,
                'notif_h30_sent_at' => null,
                'notif_h14_sent_at' => null,
                'notif_h7_sent_at' => null,
                'notif_h3_sent_at' => null,
                'notif_h1_sent_at' => null,
            ];
            if (Schema::hasColumn('agreements', 'notif_h0_sent_at')) $resetCols['notif_h0_sent_at'] = null;
            $updatePayload = array_merge($updatePayload, $resetCols);
            EmailNotification::where('agreement_id', $id)->delete();
        }

        $agrModel->update($updatePayload);

        $oldDocNum = trim((string) ($agr['document_number'] ?? ''));
        if ($docType === 'DRAFTING_REVIEW' && is_superadmin() && trim($document_number) !== '' && $document_number !== $oldDocNum) {
            $this->drafting->logHistory($id, (int) $user['id'], $userCode, date('Y-m-d'), "Document Number diisi/diperbarui oleh Bu Fajar ({$userCode}): {$document_number}", 'FILL_DOC_NO');
        }

        $oldStatusProses = strtoupper(trim((string) ($agr['status_proses'] ?? 'PENGAJUAN')));
        if ($status_proses !== $oldStatusProses) {
            $statusMeta = get_process_status_meta($status_proses);
            $oldStatusMeta = get_process_status_meta($oldStatusProses);
            $logMsg = "Status changed from [{$oldStatusMeta['label']}] to [{$statusMeta['label']}].";
            if ($status_proses === 'SELESAI' && $tanggal_selesai) {
                $logMsg .= " (Completion Date: " . format_date_medquest($tanggal_selesai) . ")";
            }
            $this->drafting->logHistory($id, (int) $user['id'], $userCode, date('Y-m-d'), $logMsg, 'STATUS_' . $status_proses);
        }

        try {
            if (!$expiry_date_na && $expiry_date && !in_array($status_proses, ['SELESAI', 'CANCELED'], true)) {
                $sisaDays = get_days_until_expiry($expiry_date);
                $dueStage = NotificationService::resolveDueMilestoneCode($sisaDays);
                if ($dueStage !== null) {
                    NotificationService::dispatchAgreementNotification($agrModel->fresh(), $dueStage, false);
                }
            }
        } catch (\Throwable $e) {
        }

        set_flash('success', 'Document details updated successfully.');
        return redirect()->route('agreements.index', ['dept' => $department, 'doc_type' => $docType]);
    }

    public function show(Request $request, ?int $id = null)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }
        $user = current_user();
        $id = $id ?? (int) $request->query('id', 0);
        $uId = (int) $user['id'];
        $uCode = strtoupper($user['kode_singkatan']);

        $agrQuery = DB::table('agreements as a')
            ->leftJoin('users as u', 'a.created_by_user_id', '=', 'u.id')
            ->select('a.*', 'u.nama_lengkap as creator_name', 'u.email as creator_email')
            ->where('a.id', $id);
        $this->access->applyScope($agrQuery, 'a');
        $agrRow = $agrQuery->first();
        if (!$agrRow) {
            set_flash('error', 'Document record not found.');
            return redirect()->route('agreements.index');
        }
        $agr = (array) $agrRow;
        $docType = strtoupper(trim((string) ($agr['doc_type'] ?? 'COOPERATION')));
        $typeMeta = get_doc_type_meta($docType);
        $isExpNa = !empty($agr['expiry_date_na']) || empty($agr['expiry_date']);
        $expInfo = get_expiry_info($agr['expiry_date'] ?? null, $isExpNa);
        $cleanLabel = preg_replace('/\s*\(Fase\s+H-\d+\)/i', '', $expInfo['short_label']);
        $effFormatted = format_date_medquest($agr['effective_date'] ?? null, !empty($agr['effective_date_na']));
        $expFormatted = format_date_medquest($agr['expiry_date'] ?? null, $isExpNa);
        $statusMeta = get_process_status_meta($agr['status_proses'] ?? 'PENGAJUAN');
        $histories = AgreementHistory::where('agreement_id', $id)->orderBy('id', 'asc')->get()->map->toArray()->all();
        $backUrl = route('agreements.index', ['dept' => $agr['department'] ?? 'ALL', 'doc_type' => $docType]);

        $parentAgreement = null;
        $suggestedChildDocNo = null;
        if ($docType === 'DRAFTING_REVIEW' && !empty($agr['parent_agreement_id'])) {
            $drMeta = $this->drafting->getDraftingDocMapAndSuggestions([$agr]);
            $parentAgreement = $drMeta['doc_map'][(int) $agr['parent_agreement_id']] ?? null;
            $suggestedChildDocNo = $drMeta['suggestions'][$id] ?? null;
        }

        $draftingParents = $docType === 'DRAFTING_REVIEW' ? $this->drafting->getDraftingParentOptions($id) : [];

        return Inertia::render('Agreements/Detail', [
            'id' => $id,
            'agr' => $agr,
            'docType' => $docType,
            'typeMeta' => $typeMeta,
            'isExpNa' => $isExpNa,
            'expInfo' => $expInfo,
            'cleanLabel' => $cleanLabel,
            'effFormatted' => $effFormatted,
            'expFormatted' => $expFormatted,
            'statusMeta' => $statusMeta,
            'histories' => $histories,
            'backUrl' => $backUrl,
            'uCode' => $uCode,
            'parentAgreement' => $parentAgreement,
            'suggestedChildDocNo' => $suggestedChildDocNo,
            'draftingParents' => $draftingParents,
            'effectiveInput' => format_date_input_medquest($agr['effective_date'] ?? null),
            'expiryInput' => format_date_input_medquest($agr['expiry_date'] ?? null),
            'tanggalSelesaiInput' => format_date_input_medquest($agr['tanggal_selesai'] ?? null),
            'createdByLog' => $agr['created_by_log'] ?? '',
            'note' => $agr['note'] ?? '',
        ]);
    }

    public function addNote(Request $request)
    {
        if (!Auth::check()) return redirect()->route('login');
        $user = current_user();
        $uId = (int) $user['id'];
        $uCode = strtoupper($user['kode_singkatan']);

        $agrId = (int) $request->input('agreement_id', 0);
        $catatanBaru = trim((string) $request->input('catatan_baru', ''));
        $tglInput = parse_date_medquest((string) $request->input('tanggal_input', '')) ?? date('Y-m-d');
        $newExpiry = parse_date_medquest((string) $request->input('new_expiry_date', ''));

        if ($request->filled('new_expiry_date') && $newExpiry === null) {
            set_flash('error', 'Invalid New Expiry Date format. Please use dd/mm/yyyy.');
            return redirect()->back();
        }

        $agrQuery = Agreement::where('id', $agrId);
        $this->access->applyScope($agrQuery);
        $agr = $agrQuery->first();
        if ($agr && $catatanBaru !== '') {
            $tglFormatted = format_date_medquest($tglInput, false);
            $stampBaru = format_created_by_stamp($uCode, $tglInput);
            $barisNoteBaru = $tglFormatted . " :\n" . $catatanBaru;
            $noteLama = trim((string) $agr->note);
            $noteFinal = ($noteLama === '' || strtoupper($noteLama) === 'N/A') ? $barisNoteBaru : $noteLama . "\n" . $barisNoteBaru;

            $logLama = trim((string) $agr->created_by_log);
            $linesLog = array_map('trim', explode("\n", $logLama));
            $logFinal = in_array($stampBaru, $linesLog, true) ? $logLama : ($logLama !== '' ? ($logLama . "\n" . $stampBaru) : $stampBaru);

            $updateData = ['note' => $noteFinal, 'created_by_log' => $logFinal];
            if ($newExpiry) {
                $updateData = array_merge($updateData, [
                    'expiry_date' => $newExpiry,
                    'expiry_date_na' => 0,
                    'notif_h90_sent_at' => null,
                    'notif_h60_sent_at' => null,
                    'notif_h30_sent_at' => null,
                    'notif_h14_sent_at' => null,
                    'notif_h7_sent_at' => null,
                    'notif_h3_sent_at' => null,
                    'notif_h1_sent_at' => null,
                ]);
            }
            $agr->update($updateData);
            AgreementHistory::create([
                'agreement_id' => $agrId,
                'user_id' => $uId,
                'kode_singkatan' => $uCode,
                'tanggal_input' => $tglInput,
                'catatan' => $catatanBaru,
                'aksi' => 'ADD_NOTE',
            ]);
            set_flash('success', "New note saved and stamped with <strong>{$stampBaru}</strong>.");
        }
        return redirect()->back();
    }

    public function destroy(Request $request)
    {
        if (!Auth::check()) return redirect()->route('login');
        $agrId = (int) $request->input('agreement_id', 0);
        $delQuery = Agreement::where('id', $agrId);
        $this->access->applyScope($delQuery);
        $delQuery->delete();
        set_flash('success', 'Document deleted successfully.');
        return redirect()->back();
    }

    public function bulkDelete(Request $request)
    {
        if (!Auth::check()) return redirect()->route('login');
        $rawIds = (array) $request->input('agreement_ids', []);
        $ids = array_values(array_unique(array_filter(array_map('intval', $rawIds), fn ($v) => $v > 0)));
        if (!empty($ids)) {
            $delQuery = Agreement::whereIn('id', $ids);
            $this->access->applyScope($delQuery);
            $deletedCount = $delQuery->delete();
            set_flash($deletedCount > 0 ? 'success' : 'error', $deletedCount > 0 ? "Successfully deleted <strong>{$deletedCount} selected document(s)</strong>." : 'No documents could be deleted.');
        } else {
            set_flash('error', 'Please select at least 1 document to delete.');
        }
        return redirect()->back();
    }

    public function updateProcessStatus(Request $request)
    {
        if (!Auth::check()) return redirect()->route('login');
        $user = current_user();
        $uId = (int) $user['id'];
        $uCode = strtoupper($user['kode_singkatan']);
        $agrId = (int) $request->input('agreement_id', 0);
        $newStatus = strtoupper(trim((string) $request->input('status_proses', 'PENGAJUAN')));
        $agrQuery = Agreement::where('id', $agrId);
        $this->access->applyScope($agrQuery);
        $agr = $agrQuery->first();
        if ($agr) {
            $allowedStatuses = strtoupper((string) $agr->doc_type) === 'DRAFTING_REVIEW'
                ? ['PENGAJUAN', 'BERJALAN', 'SELESAI', 'CANCELED']
                : ['PENGAJUAN', 'BERJALAN', 'SELESAI'];
            if (!in_array($newStatus, $allowedStatuses, true)) $newStatus = 'PENGAJUAN';

            $tglSelesai = parse_date_medquest((string) $request->input('tanggal_selesai', ''));
            if ($newStatus === 'SELESAI' && empty($tglSelesai)) $tglSelesai = date('Y-m-d');
            elseif ($newStatus !== 'SELESAI') $tglSelesai = null;

            $catatanStatus = trim((string) $request->input('catatan_status', ''));
            $statusMeta = get_process_status_meta($newStatus);
            $oldStatusMeta = get_process_status_meta($agr->status_proses ?? 'PENGAJUAN');
            $agr->update(['status_proses' => $newStatus, 'tanggal_selesai' => $tglSelesai]);
            $logMsg = "Status changed from [{$oldStatusMeta['label']}] to [{$statusMeta['label']}].";
            if ($newStatus === 'SELESAI' && $tglSelesai) {
                $logMsg .= " (Completion Date: " . format_date_medquest($tglSelesai) . ")";
            }
            if ($catatanStatus !== '') $logMsg .= "\nNote: " . $catatanStatus;
            $this->drafting->logHistory($agrId, $uId, $uCode, date('Y-m-d'), $logMsg, 'STATUS_' . $newStatus);
            set_flash('success', "Status for document #<strong>" . ($agr->no_urut_dokumen ?: $agr->id) . "</strong> updated to: <strong class='text-uppercase'>{$statusMeta['label']}</strong>.");
        }
        return redirect()->back();
    }

    public function updateDraftingDates(Request $request)
    {
        if (!Auth::check()) return redirect()->route('login');
        $user = current_user();
        $uId = (int) $user['id'];
        $uCode = strtoupper($user['kode_singkatan']);
        $agrId = (int) $request->input('agreement_id', 0);
        $agrQuery = Agreement::where('id', $agrId);
        $this->access->applyScope($agrQuery);
        $agr = $agrQuery->first();
        if ($agr && strtoupper((string) $agr->doc_type) === 'DRAFTING_REVIEW') {
            $extracted = $this->drafting->extractDraftingReviewPayload($request);
            if ($extracted['invalid']) {
                set_flash('error', 'Invalid date format in Review / Approval / Archive dates. Please use dd/mm/yyyy (one per line).');
            } else {
                $updateDates = $extracted['data'];
                unset($updateDates['form_of_agreement']);
                $agr->update($updateDates);
                $this->drafting->logHistory($agrId, $uId, $uCode, date('Y-m-d'), 'Review / Approval / Archive dates updated by ' . $uCode . '.', 'UPDATE_DATES');
                set_flash('success', 'Review / Approval / Archive dates updated successfully.');
            }
        } else {
            set_flash('error', 'Drafting Log document not found.');
        }
        return redirect()->back();
    }

    public function fillDocumentNumber(Request $request)
    {
        if (!Auth::check()) return redirect()->route('login');
        if (!is_superadmin()) {
            set_flash('error', 'Access denied. Only Superadmin or Admin can fill the Document Number.');
            return redirect()->back();
        }
        $user = current_user();
        $uCode = strtoupper($user['kode_singkatan']);
        $agrId = (int) $request->input('agreement_id', 0);
        $docNo = trim((string) $request->input('document_number', ''));
        $agr = Agreement::find($agrId);
        if (!$agr || $docNo === '') {
            set_flash('error', 'Please enter a valid Document Number.');
        } else {
            $this->drafting->saveDocumentNumberFromSuperadmin($agr, $docNo, $user);
            set_flash('success', "Document Number for #<strong>" . ($agr->no_urut_dokumen ?: $agr->id) . "</strong> saved by Bu Fajar (<strong>{$uCode}</strong>): <strong>" . e($docNo) . "</strong>.");
        }
        return redirect()->back();
    }

    public function addDepartment(Request $request)
    {
        if (!Auth::check()) return redirect()->route('login');
        if (!is_superadmin()) {
            set_flash('error', 'Access denied.');
            return redirect()->back();
        }
        $kodeDept = strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', trim((string) $request->input('kode_dept', ''))));
        $namaDept = trim((string) $request->input('nama_dept', ''));
        if ($kodeDept !== '' && $namaDept !== '') {
            Department::firstOrCreate(['kode_dept' => $kodeDept], ['nama_dept' => $namaDept]);
            set_flash('success', "Department <strong>{$kodeDept}</strong> added successfully.");
        }
        return redirect()->route('agreements.index', ['dept' => $kodeDept ?: 'ALL']);
    }

    public function uploadFile(Request $request, int $id)
    {
        if (!Auth::check()) return redirect()->route('login');
        $agrQuery = Agreement::where('id', $id);
        $this->access->applyScope($agrQuery);
        if (!$agrQuery->first()) {
            set_flash('error', 'Document record not found.');
            return redirect()->back();
        }
        if ($request->hasFile('file_dokumen') && $request->file('file_dokumen')->isValid()) {
            $file = $request->file('file_dokumen');
            $ext = strtolower($file->getClientOriginalExtension());
            $allowedExt = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx', 'xls', 'xlsx'];
            if (in_array($ext, $allowedExt, true)) {
                $uploadDir = public_path('assets/uploads');
                if (!is_dir($uploadDir)) @mkdir($uploadDir, 0775, true);
                $fileName = 'doc_' . $id . '_' . time() . '.' . $ext;
                $file->move($uploadDir, $fileName);
                Agreement::where('id', $id)->update(['file_attachment' => $fileName]);
                set_flash('success', 'Document file attached successfully.');
            } else {
                set_flash('error', 'File format must be PDF, JPG, PNG, Word, or Excel.');
            }
        }
        return redirect()->back();
    }
}
