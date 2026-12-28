<?php

namespace App\Livewire\Documents;

use App\Actions\Agreements\CreateAgreement;
use App\Enums\NotificationMilestone;
use App\Http\Requests\Agreements\StoreAgreementRequest;
use App\Livewire\Concerns\InteractsWithAgreementAccess;
use App\Livewire\Concerns\InteractsWithAgreementForm;
use App\Livewire\Concerns\ValidatesAgreementRequests;
use App\Models\Agreement;
use App\Models\DocumentType;
use App\Models\Department;
use App\Models\EmailNotification;
use App\Services\Agreements\ExpiryCalculator;
use App\Services\DraftingReview\DraftingCatalog;
use App\Support\PermissionPayload;
use App\Support\Toast;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.app')]
#[Title('Tambah Dokumen')]
class Create extends Component
{
    use InteractsWithAgreementAccess;
    use InteractsWithAgreementForm;
    use ValidatesAgreementRequests;
    use WithFileUploads;

    public mixed $drafting_review_id = '';

    /** @var array<int, string> Drafting reviews a document can still be made from. */
    public array $draftOptions = [];

    public function mount(): void
    {
        $user = $this->currentUser();
        if (! $user) {
            $this->redirectRoute('login');

            return;
        }

        abort_unless($user->can('create', [Agreement::class, $this->isDraftingPage() ? DocumentType::DRAFTING_REVIEW : DocumentType::COOPERATION]), 403);

        $this->loadDocumentTypeOptions($user);
        // Drafting reviews are added from their own page only.
        $this->allowedDocTypes = array_values(array_filter(
            $this->allowedDocTypes,
            fn (string $code): bool => ($code === DocumentType::DRAFTING_REVIEW) === $this->isDraftingPage()
        ));
        $this->documentTypeOptions = array_intersect_key($this->documentTypeOptions, array_flip($this->allowedDocTypes));
        $this->departments = Department::orderBy('id', 'asc')->get()->map->toArray()->all();
        $this->companyOptions = $this->companyOptionsList();

        $catalog = app(DraftingCatalog::class);
        $this->nextNums = array_intersect_key($catalog->nextNumbers(), array_flip($this->allowedDocTypes));

        $defaultDocType = $this->allowedDocTypes[0] ?? DocumentType::COOPERATION;
        $selectedDocType = strtoupper(trim((string) (request()->query('doc_type') ?? $defaultDocType)));
        if (! in_array($selectedDocType, $this->allowedDocTypes, true)) {
            $selectedDocType = $defaultDocType;
        }

        $defaultDept = $selectedDocType === DocumentType::COOPERATION ? 'MHO' : 'LAC';
        $defaultUserDept = strtoupper(trim((string) ($user->departemen_default ?? '')));
        $preselectedDept = strtoupper(trim((string) (
            request()->query('dept')
            ?? ($defaultUserDept !== '' && $defaultUserDept !== 'ALL' ? $defaultUserDept : $defaultDept)
        )));

        $this->draftingParents = in_array(DocumentType::DRAFTING_REVIEW, $this->allowedDocTypes, true)
            ? $catalog->parentOptions()
            : [];

        $this->draftOptions = ! $this->isDraftingPage() && $user->can('viewAnyDrafting', Agreement::class)
            ? $this->availableDrafts()
            : [];

        $today = now()->format('d/m/Y');

        $this->doc_type = $selectedDocType;
        $this->department = $preselectedDept;
        $this->no_urut_dokumen = $this->nextNums[$selectedDocType] ?? '';
        $this->tanggal_input = $today;
        $this->status_proses = 'PENGAJUAN';
        $this->serial_number = 'N/A';
        $this->effective_date = $today;
    }

    /** Copies the chosen drafting review into the form; the user then changes what differs. */
    public function updatedDraftingReviewId(mixed $value): void
    {
        if (! isset($this->draftOptions[(int) $value])) {
            $this->drafting_review_id = '';

            return;
        }

        $draft = Agreement::findOrFail((int) $value);
        foreach (['company_name', 'document_title', 'document_number', 'issued_by', 'principal_name', 'customer', 'product_description'] as $field) {
            $this->{$field} = (string) $draft->{$field};
        }
        $this->serial_number = $draft->serial_number ?: 'N/A';
        $this->note = strtoupper((string) $draft->note) === 'N/A' ? '' : (string) $draft->note;
        if ((string) $draft->department !== '') {
            $this->department = $draft->department;
        }
    }

    /** @return array<int, string> */
    private function availableDrafts(): array
    {
        return Agreement::where('doc_type', DocumentType::DRAFTING_REVIEW)
            ->where('status_proses', '!=', 'CANCELED')
            ->whereDoesntHave('derivedDocument')
            ->latest('id')
            ->get(['id', 'document_number', 'document_title', 'customer', 'product_description'])
            ->mapWithKeys(fn (Agreement $draft): array => [$draft->id => implode(' - ', array_filter([
                $draft->label(),
                $draft->customer,
                str($draft->product_description)->limit(60)->toString(),
            ]))])
            ->all();
    }

    protected function isDraftingPage(): bool
    {
        return false;
    }

    public function save(): void
    {
        $user = $this->currentUser();
        if (! $user) {
            $this->redirectRoute('login');

            return;
        }

        $payload = $this->buildAgreementPayload();
        if ($this->drafting_review_id !== '') {
            $payload['drafting_review_id'] = $this->drafting_review_id;
        }
        $file = $this->file_dokumen;
        if ($file !== null) {
            $payload['file_dokumen'] = $file;
        }

        try {
            $this->validateAgreementRequest(StoreAgreementRequest::class, $payload, $user);
        } catch (ValidationException $e) {
            $this->handleValidationException($e);

            return;
        } catch (AuthorizationException) {
            abort(403);
        }

        unset($payload['file_dokumen']);

        try {
            $agreement = app(CreateAgreement::class)->execute($payload, $user, $file);
        } catch (ValidationException $e) {
            $this->handleValidationException($e);

            return;
        } catch (AuthorizationException) {
            abort(403);
        }

        $this->flashCreated($agreement);

        $this->redirectRoute(\App\Models\Agreement::listRouteFor($agreement->doc_type), array_merge(
            ['dept' => $agreement->department ?: 'ALL'],
            $this->isDraftingPage() ? [] : ['doc_type' => $agreement->doc_type],
        ));
    }

    public function render()
    {
        $user = Auth::user();

        return view($this->isDraftingPage() ? 'livewire.drafting.create' : 'livewire.documents.create', [
            'permissions' => $user instanceof \App\Models\User ? PermissionPayload::for($user) : [],
            'draftingFields' => self::DRAFTING_FIELDS,
        ]);
    }

    private function flashCreated(\App\Models\Agreement $agreement): void
    {
        $typeTitle = DocumentType::where('code', $agreement->doc_type)->value('title') ?? $agreement->doc_type;
        $toDept = $agreement->department ? " ke departemen {$agreement->department}" : '';

        if ($agreement->doc_type === DocumentType::DRAFTING_REVIEW && trim((string) $agreement->document_number) === '') {
            Toast::success("Dokumen {$typeTitle} disimpan{$toDept} dan diteruskan ke Bu Fajar (Superadmin) untuk pengisian nomor dokumen.");

            return;
        }

        $extraMsg = '';
        if (! $agreement->expiry_date_na && $agreement->expiry_date && $agreement->status_proses !== 'CANCELED') {
            try {
                if (EmailNotification::where('agreement_id', $agreement->id)->where('status_kirim', 'like', 'SENT%')->exists()) {
                    $days = app(ExpiryCalculator::class)->daysUntilExpiry($agreement->expiry_date);
                    $stage = NotificationMilestone::resolveForDays($days);
                    if ($stage !== null) {
                        $stageLabel = $stage === NotificationMilestone::H0 ? 'Hari H (H-0)' : $stage->value;
                        $extraMsg = " Karena tanggal kedaluwarsa memasuki tahap {$stageLabel}, email pengingat otomatis dikirim ke penerima terdaftar.";
                    }
                }
            } catch (\Throwable) {
            }
        }

        Toast::success("Dokumen {$typeTitle} disimpan{$toDept} dengan cap Dibuat oleh: {$agreement->created_by_log}.{$extraMsg}");
    }
}
