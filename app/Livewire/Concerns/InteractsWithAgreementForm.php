<?php

namespace App\Livewire\Concerns;

use App\Enums\DraftingField;
use App\Models\Company;
use App\Models\DocumentType;
use App\Models\User;
use App\Services\DraftingReview\DraftingPayload;
use App\Support\Toast;
use Illuminate\Validation\ValidationException;

trait InteractsWithAgreementForm
{
    public const DRAFTING_FIELDS = [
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

    public string $doc_type = '';

    public string $department = '';

    public string $custom_dept = '';

    public mixed $no_urut_dokumen = '';

    public string $tanggal_input = '';

    public string $status_proses = 'PENGAJUAN';

    public string $tanggal_selesai = '';

    public string $company_name = '';

    public string $document_title = '';

    public string $document_number = '';

    public string $principal_name = '';

    public string $customer = '';

    public string $product_description = '';

    public string $serial_number = 'N/A';

    public string $effective_date = '';

    public bool $effective_date_na = false;

    public string $expiry_date = '';

    public bool $expiry_date_na = false;

    public bool $prefix_date_note = false;

    public string $note = '';

    public string $created_by_log = '';

    public bool $append_my_stamp = false;

    public mixed $parent_agreement_id = '';

    public string $form_of_agreement = '';

    public $file_dokumen = null;

    public array $requested_date = [''];

    public bool $requested_date_na = false;

    public array $review_sent_1 = [''];

    public bool $review_sent_1_na = false;

    public array $review_received_1 = [''];

    public bool $review_received_1_na = false;

    public array $review_sent_2 = [''];

    public bool $review_sent_2_na = false;

    public array $review_received_2 = [''];

    public bool $review_received_2_na = false;

    public string $approval_print_date = '';

    public bool $approval_print_date_na = false;

    public string $approval_signed_mjg_date = '';

    public bool $approval_signed_mjg_date_na = false;

    public string $approval_sent_date = '';

    public bool $approval_sent_date_na = false;

    public string $archived_lac_date = '';

    public bool $archived_lac_date_na = false;

    public array $nextNums = [];

    public array $departments = [];

    public array $allowedDocTypes = [];

    public array $documentTypeOptions = [];

    public array $companyOptions = [];

    public array $draftingParents = [];

    public string $suggestedChildDocNo = '';

    public function updatedDocType(string $value): void
    {
        $value = strtoupper(trim($value));
        $this->doc_type = $value;

        if ($value !== DocumentType::DRAFTING_REVIEW && $this->status_proses === 'CANCELED') {
            $this->status_proses = 'PENGAJUAN';
        }

        if (array_key_exists($value, $this->nextNums)) {
            $this->no_urut_dokumen = $this->nextNums[$value];
        }
    }

    /** Hidden until a company with departments is chosen (unlisted legacy names count as having them). */
    public function showsDepartment(): bool
    {
        return $this->company_name !== ''
            && ! Company::doesntHave('departments')->where('nama_company', $this->company_name)->exists();
    }

    // Only a user's company change clears it, so editing never drops a stored department.
    public function updatedCompanyName(): void
    {
        if (! $this->showsDepartment()) {
            $this->department = '';
            $this->custom_dept = '';
        }
    }

    protected function companyOptionsList(): array
    {
        return array_values(array_unique([
            'Medquest Jaya Global',
            'Medquest Mitra Global',
            'Medquest Mitra Indonesia',
            ...Company::orderBy('id')->pluck('nama_company')->all(),
        ]));
    }

    protected function loadDocumentTypeOptions(User $user): void
    {
        $this->allowedDocTypes = $user->allowedDocTypes();

        $this->documentTypeOptions = DocumentType::active()
            ->orderBy('id')
            ->get()
            ->filter(fn (DocumentType $type): bool => in_array($type->code, $this->allowedDocTypes, true))
            ->mapWithKeys(fn (DocumentType $type): array => [$type->code => $type->title])
            ->all();
    }

    protected function buildAgreementPayload(): array
    {
        $docType = strtoupper(trim($this->doc_type));
        $isDrafting = $docType === DocumentType::DRAFTING_REVIEW;

        $payload = [
            'doc_type' => $docType,
            'department' => strtoupper(trim($this->department)),
            'no_urut_dokumen' => $this->no_urut_dokumen === '' ? null : $this->no_urut_dokumen,
            'tanggal_input' => $this->tanggal_input,
            'status_proses' => strtoupper(trim($this->status_proses)),
            'tanggal_selesai' => $this->status_proses === 'SELESAI' ? $this->tanggal_selesai : '',
            'company_name' => $this->company_name,
            'document_title' => $this->document_title,
            'document_number' => $this->document_number,
            'principal_name' => $this->principal_name,
            'customer' => $this->customer,
            'product_description' => $this->product_description,
            'serial_number' => $this->serial_number,
            'effective_date' => $this->effective_date,
            'expiry_date' => $this->expiry_date,
            'note' => $this->note,
            'created_by_log' => $this->created_by_log,
        ];

        if ($this->custom_dept !== '') {
            $payload['custom_dept'] = $this->custom_dept;
        }

        if ($this->effective_date_na) {
            $payload['effective_date_na'] = '1';
            $payload['effective_date'] = '';
        }

        if ($this->expiry_date_na) {
            $payload['expiry_date_na'] = '1';
            $payload['expiry_date'] = '';
        }

        if ($this->prefix_date_note) {
            $payload['prefix_date_note'] = '1';
        }

        if ($this->append_my_stamp) {
            $payload['append_my_stamp'] = '1';
        }

        if ($isDrafting) {
            $payload['parent_agreement_id'] = $this->parent_agreement_id === '' || $this->parent_agreement_id === null
                ? null
                : $this->parent_agreement_id;
            $payload['form_of_agreement'] = $this->form_of_agreement;

            foreach (self::DRAFTING_FIELDS as $field) {
                $na = (bool) $this->{$field.'_na'};
                if ($na) {
                    $payload[$field.'_na'] = '1';
                    $payload[$field] = '';
                } elseif (DraftingField::isRepeatable($field)) {
                    $payload[$field] = DraftingPayload::joinLines($this->{$field});
                } else {
                    $payload[$field] = $this->{$field};
                }
            }
        }

        return $payload;
    }

    public function addReviewDate(string $field): void
    {
        if (! DraftingField::isRepeatable($field) || ! empty($this->{$field.'_na'})) {
            return;
        }

        $this->{$field}[] = '';
    }

    public function removeReviewDate(string $field, int $index): void
    {
        if (! DraftingField::isRepeatable($field) || ! isset($this->{$field}[$index])) {
            return;
        }

        $rows = $this->{$field};
        unset($rows[$index]);
        $this->{$field} = array_values($rows) ?: [''];
    }

    protected function handleValidationException(ValidationException $e): void
    {
        Toast::error($e->validator->errors()->first());
        $this->setErrorBag($e->validator->errors());
    }
}
