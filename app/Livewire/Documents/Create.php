<?php

namespace App\Livewire\Documents;

use App\Actions\Agreements\CreateAgreement;
use App\Enums\NotificationMilestone;
use App\Http\Requests\Agreements\StoreAgreementRequest;
use App\Livewire\Concerns\InteractsWithAgreementAccess;
use App\Livewire\Concerns\InteractsWithAgreementForm;
use App\Livewire\Concerns\ValidatesAgreementRequests;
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
#[Title('Add New Document')]
class Create extends Component
{
    use InteractsWithAgreementAccess;
    use InteractsWithAgreementForm;
    use ValidatesAgreementRequests;
    use WithFileUploads;

    public function mount(): void
    {
        $user = $this->currentUser();
        if (! $user) {
            $this->redirectRoute('login');

            return;
        }

        $this->loadDocumentTypeOptions($user);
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

        $today = now()->format('d/m/Y');

        $this->doc_type = $selectedDocType;
        $this->department = $preselectedDept;
        $this->no_urut_dokumen = $this->nextNums[$selectedDocType] ?? '';
        $this->tanggal_input = $today;
        $this->status_proses = 'PENGAJUAN';
        $this->serial_number = 'N/A';
        $this->effective_date = $today;
    }

    public function save(): void
    {
        $user = $this->currentUser();
        if (! $user) {
            $this->redirectRoute('login');

            return;
        }

        $payload = $this->buildAgreementPayload();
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

        $this->redirectRoute('documents.index', [
            'dept' => $agreement->department ?: 'ALL',
            'doc_type' => $agreement->doc_type,
        ]);
    }

    public function render()
    {
        $user = Auth::user();

        return view('livewire.documents.create', [
            'permissions' => $user instanceof \App\Models\User ? PermissionPayload::for($user) : [],
            'draftingFields' => self::DRAFTING_FIELDS,
        ]);
    }

    private function flashCreated(\App\Models\Agreement $agreement): void
    {
        $typeTitle = DocumentType::where('code', $agreement->doc_type)->value('title') ?? $agreement->doc_type;
        $toDept = $agreement->department ? " to department {$agreement->department}" : '';

        if ($agreement->doc_type === DocumentType::DRAFTING_REVIEW && trim((string) $agreement->document_number) === '') {
            Toast::success("Document {$typeTitle} saved{$toDept} and forwarded to Bu Fajar (Superadmin) to fill the Document Number.");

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
                        $extraMsg = " Because the expiry date enters milestone {$stageLabel}, reminder email(s) were automatically dispatched to registered recipients.";
                    }
                }
            } catch (\Throwable) {
            }
        }

        Toast::success("Document {$typeTitle} was saved{$toDept} stamped Created By: {$agreement->created_by_log}.{$extraMsg}");
    }
}
