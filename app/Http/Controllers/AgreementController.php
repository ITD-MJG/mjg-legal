<?php

namespace App\Http\Controllers;

use App\Actions\Agreements\AddDepartment;
use App\Actions\Agreements\AgreementFileStore;
use App\Actions\Agreements\BulkDeleteAgreements;
use App\Actions\Agreements\CreateAgreement;
use App\Actions\Agreements\DeleteAgreement;
use App\Actions\Agreements\FillDocumentNumber;
use App\Actions\Agreements\RecordAgreementNote;
use App\Actions\Agreements\UpdateAgreement;
use App\Actions\Agreements\UpdateDraftingDates;
use App\Actions\Agreements\UpdateProcessStatus;
use App\Enums\DocType;
use App\Enums\NotificationMilestone;
use App\Enums\ProcessStatus;
use App\Http\Requests\Agreements\FillDocumentNumberRequest;
use App\Http\Requests\Agreements\StoreAgreementRequest;
use App\Http\Requests\Agreements\StoreDepartmentRequest;
use App\Http\Requests\Agreements\StoreNoteRequest;
use App\Http\Requests\Agreements\UpdateAgreementRequest;
use App\Http\Requests\Agreements\UpdateDraftingDatesRequest;
use App\Http\Requests\Agreements\UpdateStatusRequest;
use App\Http\Requests\Agreements\UploadFileRequest;
use App\Models\Agreement;
use App\Models\AgreementHistory;
use App\Models\Department;
use App\Models\EmailNotification;
use App\Models\User;
use App\Services\Agreements\AgreementQuery;
use App\Services\Agreements\DateFormatter;
use App\Services\Agreements\ExpiryCalculator;
use App\Services\DraftingReview\DraftingCatalog;
use App\Services\Notifications\DeadlineScanner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class AgreementController extends Controller
{
    private const COMPANIES = [
        'Medquest Jaya Global',
        'Medquest Mitra Global',
        'Medquest Mitra Indonesia',
    ];

    public function __construct(
        private AgreementQuery $queries,
        private DraftingCatalog $catalog,
        private DateFormatter $dates,
        private ExpiryCalculator $expiry,
    ) {}

    public function index(Request $request)
    {
        $user = $request->user();
        if (! $user instanceof User) {
            return redirect()->route('login');
        }

        try {
            app(DeadlineScanner::class)->run();
        } catch (\Throwable) {
        }

        return Inertia::render('Agreements/Index', array_merge(
            $this->queries->dashboard($request, $user, 15),
            ['isDocumentsResource' => $request->routeIs('documents.index')]
        ));
    }

    public function create(Request $request)
    {
        $user = $request->user();
        if (! $user instanceof User) {
            return redirect()->route('login');
        }

        $allowedDocTypes = $user->allowedDocTypes();
        $departments = Department::orderBy('id', 'asc')->get()->map->toArray()->all();
        $nextNums = array_intersect_key($this->catalog->nextNumbers(), array_flip($allowedDocTypes));
        $defaultDocType = $allowedDocTypes[0] ?? DocType::COOPERATION->value;
        $selectedDocType = strtoupper(trim((string) ($request->query('doc_type') ?? $defaultDocType)));
        if (! in_array($selectedDocType, $allowedDocTypes, true)) {
            $selectedDocType = $defaultDocType;
        }
        $defaultDept = $selectedDocType === DocType::COOPERATION->value ? 'MHO' : 'LAC';
        $preselectedDept = strtoupper(trim((string) (
            $request->query('dept')
            ?? ($user->departemen_default !== 'ALL' ? $user->departemen_default : $defaultDept)
        )));
        $draftingParents = in_array(DocType::DRAFTING_REVIEW->value, $allowedDocTypes, true)
            ? $this->catalog->parentOptions()
            : [];

        return Inertia::render('Agreements/Create', [
            'departments' => $departments,
            'nextNums' => $nextNums,
            'selectedDocType' => $selectedDocType,
            'preselectedDept' => $preselectedDept,
            'draftingParents' => $draftingParents,
            'allowedDocTypes' => $allowedDocTypes,
            'companyOptions' => self::COMPANIES,
        ]);
    }

    public function store(StoreAgreementRequest $request, CreateAgreement $action)
    {
        $user = $request->user();
        $agreement = $action->execute(
            $request->except('file_dokumen'),
            $user,
            $request->file('file_dokumen')
        );

        $meta = DocType::from($agreement->doc_type)->meta();

        if ($agreement->doc_type === DocType::DRAFTING_REVIEW->value && trim((string) $agreement->document_number) === '') {
            $this->flash('success', 'Document <strong>'.e($meta['title']).'</strong> saved to department <strong>'.e($agreement->department).'</strong> and forwarded to <strong>Bu Fajar (Superadmin)</strong> to fill the Document Number.');
        } else {
            $extraMsg = '';
            if (! $agreement->expiry_date_na && $agreement->expiry_date && ! in_array($agreement->status_proses, ['SELESAI', 'CANCELED'], true)) {
                try {
                    if (EmailNotification::where('agreement_id', $agreement->id)->where('status_kirim', 'like', 'SENT%')->exists()) {
                        $days = $this->expiry->daysUntilExpiry($agreement->expiry_date);
                        $stage = NotificationMilestone::resolveForDays($days);
                        if ($stage !== null) {
                            $stageLabel = $stage === NotificationMilestone::H0 ? 'Hari H (H-0)' : $stage->value;
                            $extraMsg = ' Because the expiry date enters milestone <strong>'.e($stageLabel).'</strong>, reminder email(s) were automatically dispatched to registered recipients.';
                        }
                    }
                } catch (\Throwable) {
                }
            }
            $this->flash('success', 'Document <strong>'.e($meta['title']).'</strong> was saved to department <strong>'.e($agreement->department).'</strong> stamped Created By: <strong>'.e($agreement->created_by_log)."</strong>.{$extraMsg}");
        }

        return redirect()->route('agreements.index', [
            'dept' => $agreement->department,
            'doc_type' => $agreement->doc_type,
        ]);
    }

    public function edit(Request $request, ?string $id = null)
    {
        $user = $request->user();
        if (! $user instanceof User) {
            return redirect()->route('login');
        }

        $agreement = $this->findVisible($user, $id ?? (string) $request->query('id', ''));
        if (! $agreement) {
            $this->flash('error', 'Document record not found.');

            return redirect()->route('agreements.index');
        }

        $docType = strtoupper(trim((string) ($agreement->doc_type ?? DocType::COOPERATION->value)));
        if (! in_array($docType, $user->allowedDocTypes(), true)) {
            $this->flash('error', 'Access denied. You do not have permission to edit this document type.');

            return redirect()->route('agreements.index');
        }

        $typeMeta = DocType::tryFrom($docType)?->meta() ?? DocType::COOPERATION->meta();
        $agr = $agreement->toArray();
        $agr['effective_date_input'] = $this->dates->formatInput($agr['effective_date'] ?? null);
        $agr['expiry_date_input'] = $this->dates->formatInput($agr['expiry_date'] ?? null);
        $agr['tanggal_selesai_input'] = $this->dates->formatInput($agr['tanggal_selesai'] ?? null);

        $isExpNa = ! empty($agr['expiry_date_na']) || empty($agr['expiry_date']);
        $departments = Department::orderBy('id', 'asc')->get()->map->toArray()->all();
        $draftingParents = $docType === DocType::DRAFTING_REVIEW->value
            ? $this->catalog->parentOptions($agreement->id)
            : [];
        $suggestedChildDocNo = null;
        if ($docType === DocType::DRAFTING_REVIEW->value && ! empty($agr['parent_agreement_id'])) {
            $meta = $this->catalog->docMapAndSuggestions([$agr]);
            $suggestedChildDocNo = $meta['suggestions'][$agreement->id] ?? null;
        }

        return Inertia::render('Agreements/Edit', [
            'id' => $agreement->id,
            'uuid' => $agreement->uuid,
            'agr' => $agr,
            'docType' => $docType,
            'typeMeta' => $typeMeta,
            'departments' => $departments,
            'isExpNa' => $isExpNa,
            'draftingParents' => $draftingParents,
            'suggestedChildDocNo' => $suggestedChildDocNo,
            'allowedDocTypes' => $user->allowedDocTypes(),
            'companyOptions' => self::COMPANIES,
        ]);
    }

    public function update(UpdateAgreementRequest $request, Agreement $agreement, UpdateAgreement $action)
    {
        $agreement = $action->execute(
            $agreement,
            $request->except('file_dokumen'),
            $request->user(),
            $request->file('file_dokumen')
        );

        $this->flash('success', 'Document details updated successfully.');

        return redirect()->route('agreements.index', [
            'dept' => $agreement->department,
            'doc_type' => $agreement->doc_type,
        ]);
    }

    public function show(Request $request, ?string $id = null)
    {
        $user = $request->user();
        if (! $user instanceof User) {
            return redirect()->route('login');
        }

        $lookup = (string) ($id ?? $request->query('id', ''));
        $uCode = strtoupper((string) $user->kode_singkatan);

        $agrQuery = DB::table('agreements as a')
            ->leftJoin('users as u', 'a.created_by_user_id', '=', 'u.id')
            ->select('a.*', 'u.nama_lengkap as creator_name', 'u.email as creator_email')
            ->where(function ($query) use ($lookup) {
                $query->where('a.uuid', $lookup);
                if (ctype_digit($lookup)) {
                    $query->orWhere('a.id', (int) $lookup);
                }
            });
        $this->queries->visibleTo($agrQuery, $user, 'a');
        $agrRow = $agrQuery->first();
        if (! $agrRow) {
            $this->flash('error', 'Document record not found.');

            return redirect()->route('agreements.index');
        }

        $agr = (array) $agrRow;
        $id = (int) $agr['id'];
        $docType = strtoupper(trim((string) ($agr['doc_type'] ?? DocType::COOPERATION->value)));
        $typeMeta = DocType::tryFrom($docType)?->meta() ?? DocType::COOPERATION->meta();
        $isExpNa = ! empty($agr['expiry_date_na']) || empty($agr['expiry_date']);
        $expInfo = $this->expiry->expiryInfo($agr['expiry_date'] ?? null, $isExpNa);
        $cleanLabel = preg_replace('/\s*\(Fase\s+H-\d+\)/i', '', $expInfo['short_label']);
        $effFormatted = $this->dates->format($agr['effective_date'] ?? null, ! empty($agr['effective_date_na']));
        $expFormatted = $this->dates->format($agr['expiry_date'] ?? null, $isExpNa);
        $statusMeta = ProcessStatus::tryFrom(strtoupper(trim((string) ($agr['status_proses'] ?? ProcessStatus::PENGAJUAN->value))))
            ?->meta() ?? ProcessStatus::PENGAJUAN->meta();
        $histories = AgreementHistory::where('agreement_id', $id)->orderBy('id', 'asc')->get()->map->toArray()->all();
        $backUrl = route('agreements.index', ['dept' => $agr['department'] ?? 'ALL', 'doc_type' => $docType]);

        $parentAgreement = null;
        $suggestedChildDocNo = null;
        if ($docType === DocType::DRAFTING_REVIEW->value && ! empty($agr['parent_agreement_id'])) {
            $drMeta = $this->catalog->docMapAndSuggestions([$agr]);
            $parentAgreement = $drMeta['doc_map'][(int) $agr['parent_agreement_id']] ?? null;
            $suggestedChildDocNo = $drMeta['suggestions'][$id] ?? null;
        }

        $draftingParents = $docType === DocType::DRAFTING_REVIEW->value
            ? $this->catalog->parentOptions($id)
            : [];

        return Inertia::render('Agreements/Detail', [
            'id' => $id,
            'uuid' => $agr['uuid'],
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
            'effectiveInput' => $this->dates->formatInput($agr['effective_date'] ?? null),
            'expiryInput' => $this->dates->formatInput($agr['expiry_date'] ?? null),
            'tanggalSelesaiInput' => $this->dates->formatInput($agr['tanggal_selesai'] ?? null),
            'createdByLog' => $agr['created_by_log'] ?? '',
            'note' => $agr['note'] ?? '',
        ]);
    }

    public function destroy(Request $request, Agreement $agreement, DeleteAgreement $action)
    {
        $user = $request->user();
        if (! $user instanceof User) {
            return redirect()->route('login');
        }
        if (! $user->can('delete', $agreement)) {
            $this->flash('error', 'Document record not found.');

            return redirect()->back();
        }

        $action->execute($agreement);
        $this->flash('success', 'Document deleted successfully.');

        return redirect()->back();
    }

    public function bulkDelete(Request $request, BulkDeleteAgreements $action)
    {
        $user = $request->user();
        if (! $user instanceof User) {
            return redirect()->route('login');
        }

        $rawIds = (array) $request->input('agreement_ids', []);
        if ($rawIds === []) {
            $this->flash('error', 'Please select at least 1 document to delete.');

            return redirect()->back();
        }

        $deleted = $action->execute($rawIds, $user);
        if ($deleted > 0) {
            $this->flash('success', "Successfully deleted <strong>{$deleted} selected document(s)</strong>.");
        } else {
            $this->flash('error', 'No documents could be deleted.');
        }

        return redirect()->back();
    }

    public function updateStatus(UpdateStatusRequest $request, Agreement $agreement, UpdateProcessStatus $action)
    {
        $action->execute($agreement, $request->all(), $request->user());
        $agreement->refresh();
        $status = ProcessStatus::tryFrom(strtoupper(trim((string) $agreement->status_proses)))
            ?? ProcessStatus::PENGAJUAN;
        $label = $status->label();
        $number = $agreement->no_urut_dokumen ?: $agreement->id;
        $this->flash('success', "Status for document #<strong>{$number}</strong> updated to: <strong class='text-uppercase'>{$label}</strong>.");

        return redirect()->back();
    }

    public function storeNote(StoreNoteRequest $request, Agreement $agreement, RecordAgreementNote $action)
    {
        $user = $request->user();
        try {
            $saved = $action->execute($agreement, $request->all(), $user);
        } catch (ValidationException $e) {
            $this->flash('error', $e->validator->errors()->first());

            return redirect()->back();
        }

        if ($saved) {
            $tanggalInput = $this->dates->parse((string) $request->input('tanggal_input', '')) ?? date('Y-m-d');
            $stamp = $this->dates->createdByStamp((string) $user->kode_singkatan, $tanggalInput);
            $this->flash('success', 'New note saved and stamped with <strong>'.e($stamp).'</strong>.');
        }

        return redirect()->back();
    }

    public function updateDraftingDates(UpdateDraftingDatesRequest $request, Agreement $agreement, UpdateDraftingDates $action)
    {
        try {
            $action->execute($agreement, $request->all(), $request->user());
        } catch (ValidationException $e) {
            $this->flash('error', $e->validator->errors()->first());

            return redirect()->back();
        }
        $this->flash('success', 'Review / Approval / Archive dates updated successfully.');

        return redirect()->back();
    }

    public function fillDocumentNumber(FillDocumentNumberRequest $request, Agreement $agreement, FillDocumentNumber $action)
    {
        $user = $request->user();
        $docNo = trim((string) $request->input('document_number', ''));
        try {
            $action->execute($agreement, $docNo, $user);
        } catch (ValidationException $e) {
            $this->flash('error', $e->validator->errors()->first());

            return redirect()->back();
        }

        $agreement->refresh();
        $uCode = strtoupper((string) $user->kode_singkatan);
        $number = $agreement->no_urut_dokumen ?: $agreement->id;
        $this->flash('success', "Document Number for #<strong>{$number}</strong> saved by Bu Fajar (<strong>{$uCode}</strong>): <strong>".e($docNo).'</strong>.');

        return redirect()->back();
    }

    public function storeFile(UploadFileRequest $request, Agreement $agreement, AgreementFileStore $files)
    {
        if ($request->hasFile('file_dokumen') && $request->file('file_dokumen')->isValid()) {
            try {
                $files->store($agreement, $request->file('file_dokumen'));
                $this->flash('success', 'Document file attached successfully.');
            } catch (ValidationException $e) {
                $this->flash('error', $e->validator->errors()->first());
            }
        }

        return redirect()->back();
    }

    public function storeDepartment(StoreDepartmentRequest $request, AddDepartment $action)
    {
        $department = $action->execute(
            (string) $request->input('kode_dept', ''),
            (string) $request->input('nama_dept', '')
        );
        $this->flash('success', "Department <strong>{$department->kode_dept}</strong> added successfully.");

        return redirect()->route('agreements.index', ['dept' => $department->kode_dept ?: 'ALL']);
    }

    private function findVisible(User $user, string $id): ?Agreement
    {
        if ($id === '') {
            return null;
        }

        $agreement = (new Agreement)->resolveRouteBinding($id);
        if (! $agreement) {
            return null;
        }

        $visible = $this->queries->visibleTo(DB::table('agreements'), $user)->where('id', $agreement->id)->exists();

        return $visible ? $agreement : null;
    }

    private function flash(string $type, string $message): void
    {
        session()->flash('medquest_flash', [
            'type' => $type,
            'message' => $message,
        ]);
    }
}
