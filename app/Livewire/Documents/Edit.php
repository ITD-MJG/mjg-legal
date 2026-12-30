<?php

namespace App\Livewire\Documents;

use App\Actions\Agreements\DeleteAgreement;
use App\Enums\DraftingField;
use App\Actions\Agreements\UpdateAgreement;
use App\Http\Requests\Agreements\UpdateAgreementRequest;
use App\Livewire\Concerns\InteractsWithAgreementAccess;
use App\Livewire\Concerns\InteractsWithAgreementForm;
use App\Livewire\Concerns\ValidatesAgreementRequests;
use App\Models\Agreement;
use App\Models\Department;
use App\Models\DocumentType;
use App\Services\Agreements\DateFormatter;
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
#[Title('Ubah Dokumen')]
class Edit extends Component
{
    use InteractsWithAgreementAccess;
    use InteractsWithAgreementForm;
    use ValidatesAgreementRequests;
    use WithFileUploads;

    public ?Agreement $agreement = null;

    public string $typeLabel = '';

    public bool $isExpNa = false;

    public function mount(string $document = ''): void
    {
        $user = $this->currentUser();
        if (! $user) {
            $this->redirectRoute('login');

            return;
        }

        $agreement = $this->findVisibleAgreement($user, $document);
        if (! $agreement) {
            Toast::error('Data dokumen tidak ditemukan.');
            $this->redirectRoute('documents.index');

            return;
        }

        abort_unless($user->can('update', $agreement), 403);

        $docType = strtoupper(trim((string) ($agreement->doc_type ?? DocumentType::COOPERATION)));
        $this->loadDocumentTypeOptions($user);

        if (! in_array($docType, $this->allowedDocTypes, true)) {
            Toast::error('Akses ditolak. Anda tidak berhak mengubah jenis dokumen ini.');
            $this->redirectRoute('documents.index');

            return;
        }

        $this->agreement = $agreement;
        $this->departments = Department::orderBy('id', 'asc')->get()->map->toArray()->all();
        $this->companyOptions = $this->companyOptionsList();
        $this->typeLabel = DocumentType::where('code', $docType)->value('title') ?? $docType;

        $this->fillFormFromAgreement($agreement, $docType);

        $catalog = app(DraftingCatalog::class);
        $this->draftingParents = $docType === DocumentType::DRAFTING_REVIEW
            ? $catalog->parentOptions($agreement->id)
            : [];

        if ($docType === DocumentType::DRAFTING_REVIEW && ! empty($agreement->parent_agreement_id)) {
            $meta = $catalog->docMapAndSuggestions([$agreement->toArray()]);
            $this->suggestedChildDocNo = (string) ($meta['suggestions'][$agreement->id] ?? '');
        }
    }

    public function save(): void
    {
        $user = $this->currentUser();
        if (! $user) {
            $this->redirectRoute('login');

            return;
        }

        if (! $this->agreement) {
            Toast::error('Data dokumen tidak ditemukan.');
            $this->redirectRoute('documents.index');

            return;
        }

        abort_unless($user->can('update', $this->agreement), 403);

        $payload = $this->buildAgreementPayload();
        $file = $this->file_dokumen;
        if ($file !== null) {
            $payload['file_dokumen'] = $file;
        }

        try {
            $this->validateAgreementRequest(UpdateAgreementRequest::class, $payload, $user, $this->agreement);
        } catch (ValidationException $e) {
            $this->handleValidationException($e);

            return;
        } catch (AuthorizationException) {
            abort(403);
        }

        unset($payload['file_dokumen']);

        try {
            $agreement = app(UpdateAgreement::class)->execute($this->agreement, $payload, $user, $file);
        } catch (ValidationException $e) {
            $this->handleValidationException($e);

            return;
        } catch (AuthorizationException) {
            abort(403);
        }

        Toast::success('Rincian dokumen berhasil diperbarui.');

        $this->redirectRoute(Agreement::listRouteFor($agreement->doc_type), array_merge(
            ['dept' => $agreement->department],
            $agreement->doc_type === DocumentType::DRAFTING_REVIEW ? [] : ['doc_type' => $agreement->doc_type],
        ));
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
        $this->redirectRoute(Agreement::listRouteFor($this->doc_type));
    }

    public function render()
    {
        $user = Auth::user();

        return view('livewire.documents.edit', [
            'permissions' => $user instanceof \App\Models\User ? PermissionPayload::for($user) : [],
            'draftingFields' => self::DRAFTING_FIELDS,
            'agr' => $this->agreement?->toArray() ?? [],
        ]);
    }

    private function fillFormFromAgreement(Agreement $agreement, string $docType): void
    {
        $dates = app(DateFormatter::class);
        $agr = $agreement->toArray();

        $this->doc_type = $docType;
        $this->department = (string) ($agr['department'] ?? '');
        $this->custom_dept = '';
        $this->no_urut_dokumen = $agr['no_urut_dokumen'] ?? '';
        $this->tanggal_input = now()->format('d/m/Y');
        $this->status_proses = (string) ($agr['status_proses'] ?: 'PENGAJUAN');
        $this->tanggal_selesai = $dates->formatInput($agr['tanggal_selesai'] ?? null);
        $this->company_name = (string) ($agr['company_name'] ?? '');
        $this->document_title = (string) ($agr['document_title'] ?? '');
        $this->document_number = (string) ($agr['document_number'] ?? '');
        $this->principal_name = (string) ($agr['principal_name'] ?? '');
        $this->customer = (string) ($agr['customer'] ?? '');
        $this->product_description = (string) ($agr['product_description'] ?? '');
        $this->serial_number = (string) ($agr['serial_number'] ?: 'N/A');
        $this->note = (string) ($agr['note'] ?? '');
        $this->created_by_log = (string) ($agr['created_by_log'] ?? '');
        $this->parent_agreement_id = $agr['parent_agreement_id'] ?? '';
        $this->form_of_agreement = (string) ($agr['form_of_agreement'] ?? '');

        $this->effective_date_na = ! empty($agr['effective_date_na']);
        $this->effective_date = $this->effective_date_na ? '' : $dates->formatInput($agr['effective_date'] ?? null);

        $this->isExpNa = ! empty($agr['expiry_date_na']) || empty($agr['expiry_date']);
        $this->expiry_date_na = $this->isExpNa;
        $this->expiry_date = $this->isExpNa ? '' : $dates->formatInput($agr['expiry_date'] ?? null);

        foreach (self::DRAFTING_FIELDS as $field) {
            $raw = $agr[$field] ?? null;
            $isNa = is_string($raw) && trim($raw) === 'N/A';
            $this->{$field.'_na'} = $isNa;
            $formatted = ($isNa || $raw === null || $raw === '')
                ? ''
                : $dates->formatOptionalInput((string) $raw);
            $this->{$field} = DraftingField::isRepeatable($field)
                ? ($formatted === '' ? [''] : explode("\n", $formatted))
                : $formatted;
        }
    }
}
