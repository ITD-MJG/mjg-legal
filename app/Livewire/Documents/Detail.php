<?php

namespace App\Livewire\Documents;

use App\Actions\Agreements\AddDepartment;
use App\Actions\Agreements\AgreementFileStore;
use App\Actions\Agreements\BulkDeleteAgreements;
use App\Actions\Agreements\DeleteAgreement;
use App\Actions\Agreements\FillDocumentNumber;
use App\Actions\Agreements\RecordAgreementNote;
use App\Actions\Agreements\UpdateDraftingDates;
use App\Enums\DraftingField;
use App\Enums\ProcessStatus;
use App\Http\Requests\Agreements\FillDocumentNumberRequest;
use App\Http\Requests\Agreements\StoreDepartmentRequest;
use App\Http\Requests\Agreements\StoreNoteRequest;
use App\Http\Requests\Agreements\UpdateDraftingDatesRequest;
use App\Http\Requests\Agreements\UploadFileRequest;
use App\Livewire\Concerns\InteractsWithAgreementAccess;
use App\Livewire\Concerns\InteractsWithAgreementForm;
use App\Livewire\Concerns\ValidatesAgreementRequests;
use App\Models\Agreement;
use App\Models\AgreementHistory;
use App\Models\DocumentType;
use App\Models\EmailNotification;
use App\Services\Agreements\StatusWorkflow;
use App\Services\Agreements\DateFormatter;
use App\Services\Agreements\ExpiryCalculator;
use App\Services\DraftingReview\DraftingCatalog;
use App\Services\DraftingReview\DraftingPayload;
use App\Support\PermissionPayload;
use App\Support\Toast;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.app')]
#[Title('Rincian Dokumen')]
class Detail extends Component
{
    private const DRAFTING_FIELDS = [
        'requested_date',
        'review_sent_1',
        'review_received_1',
        'review_sent_2',
        'review_received_2',
        'approval_print_date',
        'approval_signed_mjg_date',
        'approval_sent_date',
        'archived_lac_date',
    ];

    use InteractsWithAgreementAccess;
    use ValidatesAgreementRequests;
    use WithFileUploads;

    public ?Agreement $agreement = null;

    public array $noteForm = [
        'catatan_baru' => '',
        'tanggal_input' => '',
        'new_expiry_date' => '',
    ];

    public array $documentNumberForm = [
        'document_number' => '',
    ];

    public array $draftingForm = [];

    public array $draftingNa = [];

    public $file_dokumen = null;

    public function mount(string $document = ''): void
    {
        $user = $this->currentUser();
        if (! $user) {
            $this->redirectRoute('login');

            return;
        }

        $lookup = $document !== '' ? $document : (string) request()->query('id', '');
        $agreement = $this->findVisibleAgreement($user, $lookup);
        if (! $agreement) {
            Toast::error('Data dokumen tidak ditemukan.');
            $this->redirectRoute('documents.index');

            return;
        }

        abort_unless($user->can('view', $agreement), 403);

        $this->agreement = $agreement;
        $this->initializeActionState();
    }

    public function storeNote(mixed $dataOrUuid = null, ?array $data = null): void
    {
        $user = $this->currentUser();
        $agreement = $this->authorizedAgreement($user, 'update');

        $payload = $this->actionPayload($dataOrUuid, $data, $this->noteForm);

        try {
            $this->validateAgreementRequest(StoreNoteRequest::class, $payload, $user, $agreement);
            $saved = app(RecordAgreementNote::class)->execute($agreement, $payload, $user);
        } catch (ValidationException $e) {
            $this->handleValidationException($e);

            return;
        } catch (AuthorizationException) {
            abort(403);
        }

        if ($saved) {
            $dates = app(DateFormatter::class);
            $tanggalInput = $dates->parse((string) ($payload['tanggal_input'] ?? '')) ?? date('Y-m-d');
            $stamp = $dates->createdByStamp((string) $user->kode_singkatan, $tanggalInput);
            Toast::success("Catatan baru disimpan dengan cap {$stamp}.");
        }

        $agreement->refresh();
        $this->noteForm = ['catatan_baru' => '', 'tanggal_input' => '', 'new_expiry_date' => ''];
        $this->redirectRoute('documents.show', ['document' => $agreement->uuid]);
    }

    public function updateDraftingDates(mixed $dataOrUuid = null, ?array $data = null): void
    {
        $user = $this->currentUser();
        $agreement = $this->authorizedAgreement($user, 'manageDraftingDates');

        if (is_array($dataOrUuid) && $data === null) {
            $payload = $dataOrUuid;
        } elseif (is_array($data)) {
            $payload = $data;
        } else {
            $payload = $this->draftingPayloadFromForm();
        }

        try {
            $this->validateAgreementRequest(UpdateDraftingDatesRequest::class, $payload, $user, $agreement);
            app(UpdateDraftingDates::class)->execute($agreement, $payload, $user);
        } catch (ValidationException $e) {
            $this->handleValidationException($e);

            return;
        } catch (AuthorizationException) {
            abort(403);
        }

        $agreement->refresh();
        $this->loadDraftingForm($agreement);
        Toast::success('Tanggal review / persetujuan / arsip berhasil diperbarui.');
        $this->redirectRoute('documents.show', ['document' => $agreement->uuid]);
    }

    public function fillDocumentNumber(mixed $numberOrUuid = null, ?string $maybeNumber = null): void
    {
        $user = $this->currentUser();
        $agreement = $this->authorizedAgreement($user, 'update');
        abort_unless($user->can('fillDocumentNumber', Agreement::class), 403);

        if (is_string($maybeNumber)) {
            $documentNumber = $maybeNumber;
        } elseif (is_array($numberOrUuid)) {
            $documentNumber = (string) ($numberOrUuid['document_number'] ?? '');
        } elseif (is_string($numberOrUuid)) {
            $documentNumber = $numberOrUuid;
        } else {
            $documentNumber = (string) ($this->documentNumberForm['document_number'] ?? '');
        }

        $documentNumber = trim($documentNumber);
        $payload = ['document_number' => $documentNumber];

        try {
            $this->validateAgreementRequest(FillDocumentNumberRequest::class, $payload, $user, $agreement);
            app(FillDocumentNumber::class)->execute($agreement, $documentNumber, $user);
        } catch (ValidationException $e) {
            $this->handleValidationException($e);

            return;
        } catch (AuthorizationException) {
            abort(403);
        }

        $agreement->refresh();
        $uCode = strtoupper((string) $user->kode_singkatan);
        $number = $agreement->no_urut_dokumen ?: $agreement->id;
        Toast::success("Nomor dokumen untuk #{$number} disimpan oleh Bu Fajar ({$uCode}): {$documentNumber}.");
        $this->documentNumberForm = ['document_number' => $agreement->document_number ?: $documentNumber];
        $this->redirectRoute('documents.show', ['document' => $agreement->uuid]);
    }

    public function storeFile(mixed $uploaded = null): void
    {
        $user = $this->currentUser();
        $agreement = $this->authorizedAgreement($user, 'update');

        $file = $uploaded instanceof UploadedFile ? $uploaded : $this->file_dokumen;
        if (! $file instanceof UploadedFile) {
            return;
        }

        try {
            $this->validateAgreementRequest(UploadFileRequest::class, ['file_dokumen' => $file], $user, $agreement);
            app(AgreementFileStore::class)->store($agreement, $file);
            app(StatusWorkflow::class)->advance($agreement, $agreement->getAttributes(), $user, true);
        } catch (ValidationException $e) {
            $this->handleValidationException($e);

            return;
        } catch (AuthorizationException) {
            abort(403);
        }

        $agreement->refresh();
        $this->file_dokumen = null;
        Toast::success('Berkas dokumen berhasil dilampirkan.');
        $this->redirectRoute('documents.show', ['document' => $agreement->uuid]);
    }

    public function delete(): void
    {
        $user = $this->currentUser();
        if (! $user) {
            $this->redirectRoute('login');

            return;
        }

        if (! $this->agreement || ! $user->can('delete', $this->agreement)) {
            Toast::error('Data dokumen tidak ditemukan.');
            $this->redirectRoute('documents.index');

            return;
        }

        app(DeleteAgreement::class)->execute($this->agreement);
        Toast::success('Dokumen berhasil dihapus.');
        $this->redirectRoute(Agreement::listRouteFor($this->agreement->doc_type));
    }

    public function bulkDelete(array $ids = []): void
    {
        $user = $this->currentUser();
        if (! $user) {
            $this->redirectRoute('login');

            return;
        }

        if ($ids === []) {
            Toast::error('Pilih minimal 1 dokumen untuk dihapus.');
            $this->redirectRoute('documents.index');

            return;
        }

        // Read before deleting: the hydrated model loads lazily and may be among the deleted rows.
        $listRoute = Agreement::listRouteFor($this->agreement?->doc_type);
        $deleted = app(BulkDeleteAgreements::class)->execute($ids, $user);
        if ($deleted > 0) {
            Toast::success("{$deleted} dokumen terpilih berhasil dihapus.");
        } else {
            Toast::error('Tidak ada dokumen yang dapat dihapus.');
        }

        $this->redirectRoute($listRoute);
    }

    public function addDepartment(array $data): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->can('create-departments'), 403);

        try {
            $this->validateAgreementRequest(StoreDepartmentRequest::class, $data, $user);
            $department = app(AddDepartment::class)->execute(
                (string) ($data['kode_dept'] ?? ''),
                (string) ($data['nama_dept'] ?? '')
            );
        } catch (ValidationException $e) {
            $this->handleValidationException($e);

            return;
        }

        Toast::success("Departemen {$department->kode_dept} berhasil ditambahkan.");
        $this->redirectRoute('documents.index', ['dept' => $department->kode_dept ?: 'ALL']);
    }

    public function render()
    {
        $user = Auth::user();
        if (! $this->agreement || ! $user instanceof \App\Models\User) {
            abort(404);
        }

        $agreement = $this->agreement->fresh();
        if (! $agreement) {
            abort(404);
        }

        $dates = app(DateFormatter::class);
        $expiry = app(ExpiryCalculator::class);
        $catalog = app(DraftingCatalog::class);

        $id = (int) $agreement->id;
        $uCode = strtoupper((string) $user->kode_singkatan);
        $agrRow = DB::table('agreements as a')
            ->select('a.*')
            ->where('a.id', $id)
            ->first();

        [$agr] = Agreement::withIssuerNames([(array) $agrRow]);
        $docType = strtoupper(trim((string) ($agr['doc_type'] ?? DocumentType::COOPERATION)));
        $typeLabel = DocumentType::where('code', $docType)->value('title') ?? $docType;
        $isExpNa = ! empty($agr['expiry_date_na']) || empty($agr['expiry_date']);
        $expInfo = $expiry->expiryInfo($agr['expiry_date'] ?? null, $isExpNa);
        $cleanLabel = preg_replace('/\s*\(Fase\s+H-\d+\)/i', '', $expInfo['short_label']);
        $effFormatted = $dates->format($agr['effective_date'] ?? null, ! empty($agr['effective_date_na']));
        $expFormatted = $dates->format($agr['expiry_date'] ?? null, $isExpNa);
        $statusMeta = ProcessStatus::tryFrom(strtoupper(trim((string) ($agr['status_proses'] ?? ProcessStatus::PENGAJUAN->value))))
            ?->meta() ?? ProcessStatus::PENGAJUAN->meta();
        $histories = AgreementHistory::where('agreement_id', $id)->orderBy('id', 'asc')->get()->map->toArray()->all();

        $parentAgreement = null;
        $suggestedChildDocNo = null;
        if ($docType === DocumentType::DRAFTING_REVIEW && ! empty($agr['parent_agreement_id'])) {
            $drMeta = $catalog->docMapAndSuggestions([$agr]);
            $parentAgreement = $drMeta['doc_map'][(int) $agr['parent_agreement_id']] ?? null;
            $suggestedChildDocNo = $drMeta['suggestions'][$id] ?? null;
        }

        // The other side of a draft-to-document link, shown to users who may open it.
        $record = Agreement::find($id);
        $linked = $docType === DocumentType::DRAFTING_REVIEW ? $record?->derivedDocument : $record?->draftingReview;
        if ($linked && ! $user->can('view', $linked)) {
            $linked = null;
        }

        $draftingParents = $docType === DocumentType::DRAFTING_REVIEW
            ? $catalog->parentOptions($id)
            : [];

        $permissions = PermissionPayload::for($user);

        return view('livewire.documents.detail', [
            'id' => $id,
            'uuid' => $agr['uuid'],
            'agr' => $agr,
            'docType' => $docType,
            'typeLabel' => $typeLabel,
            'isExpNa' => $isExpNa,
            'expInfo' => $expInfo,
            'cleanLabel' => $cleanLabel,
            'effFormatted' => $effFormatted,
            'expFormatted' => $expFormatted,
            'statusMeta' => $statusMeta,
            'histories' => $histories,
            'uCode' => $uCode,
            'parentAgreement' => $parentAgreement,
            'linkedRecord' => $linked,
            'suggestedChildDocNo' => $suggestedChildDocNo,
            'draftingParents' => $draftingParents,
            'effectiveInput' => $dates->formatInput($agr['effective_date'] ?? null),
            'expiryInput' => $dates->formatInput($agr['expiry_date'] ?? null),
            'tanggalSelesaiInput' => $dates->formatInput($agr['tanggal_selesai'] ?? null),
            'createdByLog' => $agr['created_by_log'] ?? '',
            'note' => $agr['note'] ?? '',
            'draftingFields' => self::DRAFTING_FIELDS,
            'permissions' => $permissions,
        ]);
    }

    private function handleValidationException(ValidationException $e): void
    {
        Toast::error($e->validator->errors()->first());
        $this->setErrorBag($e->validator->errors());

        if (! $this->agreement) {
            return;
        }

        session()->flash(
            'errors',
            (new ViewErrorBag)->put('default', $e->validator->errors())
        );

        $this->redirectRoute('documents.show', ['document' => $this->agreement->uuid]);
    }

    private function authorizedAgreement(?\App\Models\User $user, string $ability): Agreement
    {
        if (! $user) {
            $this->redirectRoute('login');
            abort(403);
        }

        if (! $this->agreement) {
            Toast::error('Data dokumen tidak ditemukan.');
            $this->redirectRoute('documents.index');
            abort(404);
        }

        abort_unless($user->can($ability, $this->agreement), 403);

        return $this->agreement;
    }

    private function actionPayload(mixed $first, ?array $second, array $default): array
    {
        if (is_array($first) && $second === null) {
            return array_merge($default, $first);
        }

        if (is_array($second)) {
            return array_merge($default, $second);
        }

        return $default;
    }

    private function draftingPayloadFromForm(): array
    {
        $payload = [];
        foreach (self::DRAFTING_FIELDS as $field) {
            if (! empty($this->draftingNa[$field])) {
                $payload[$field.'_na'] = '1';
            } elseif (DraftingField::isRepeatable($field)) {
                $payload[$field] = DraftingPayload::joinLines($this->draftingForm[$field] ?? '');
            } else {
                $payload[$field] = (string) ($this->draftingForm[$field] ?? '');
            }
        }

        return $payload;
    }

    private function initializeActionState(): void
    {
        if (! $this->agreement) {
            return;
        }

        $agreement = $this->agreement;
        $dates = app(DateFormatter::class);

        $this->noteForm = ['catatan_baru' => '', 'tanggal_input' => '', 'new_expiry_date' => ''];

        $suggested = null;
        if ($agreement->doc_type === DocumentType::DRAFTING_REVIEW) {
            $meta = app(DraftingCatalog::class)->docMapAndSuggestions([$agreement->toArray()]);
            $suggested = $meta['suggestions'][$agreement->id] ?? null;
        }

        $this->documentNumberForm = [
            'document_number' => (string) ($agreement->document_number ?: ($suggested ?: '')),
        ];

        $this->loadDraftingForm($agreement);
        $this->file_dokumen = null;
    }

    private function loadDraftingForm(Agreement $agreement): void
    {
        $dates = app(DateFormatter::class);
        $this->draftingForm = [];
        $this->draftingNa = [];

        foreach (self::DRAFTING_FIELDS as $field) {
            $raw = $agreement->{$field};
            $isNa = $raw === 'N/A';
            $this->draftingNa[$field] = $isNa;
            $formatted = $isNa || $raw === null ? '' : $dates->formatOptionalInput((string) $raw);
            $this->draftingForm[$field] = DraftingField::isRepeatable($field)
                ? ($formatted === '' ? [''] : explode("\n", $formatted))
                : $formatted;
        }
    }
}
