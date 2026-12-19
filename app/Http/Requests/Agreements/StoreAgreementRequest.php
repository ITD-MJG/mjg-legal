<?php

namespace App\Http\Requests\Agreements;

use App\Enums\DocType;
use App\Models\Agreement;
use App\Models\User;
use App\Services\Agreements\DateFormatter;
use App\Services\DraftingReview\DraftingPayload;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreAgreementRequest extends FormRequest
{
    private const ALLOWED_EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx', 'xls', 'xlsx'];

    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user instanceof User) {
            return false;
        }

        $docType = strtoupper(trim((string) $this->input('doc_type', 'COOPERATION')));

        return $user->can('create', [Agreement::class, $docType]);
    }

    public function rules(): array
    {
        return [
            'doc_type' => ['required', 'string', Rule::in(array_column(DocType::cases(), 'value'))],
            'department' => ['nullable', 'string', 'max:30'],
            'custom_dept' => ['nullable', 'string', 'max:30'],
            'no_urut_dokumen' => ['nullable', 'integer'],
            'document_title' => ['nullable', 'string'],
            'document_number' => ['nullable', 'string'],
            'issued_by' => ['nullable', 'string', 'max:255'],
            'principal_name' => ['nullable', 'string', 'max:255'],
            'customer' => ['nullable', 'string', 'max:255'],
            'product_description' => ['nullable', 'string'],
            'form_of_agreement' => ['nullable', 'string', 'max:150'],
            'serial_number' => ['nullable', 'string', 'max:150'],
            'company_name' => ['nullable', 'string', 'max:150'],
            'custom_company' => ['nullable', 'string', 'max:150'],
            'parent_agreement_id' => ['nullable', 'integer'],
            'tanggal_input' => ['nullable', 'string'],
            'tanggal_selesai' => ['nullable', 'string'],
            'effective_date' => ['nullable', 'string'],
            'effective_date_na' => ['nullable'],
            'expiry_date' => ['nullable', 'string'],
            'expiry_date_na' => ['nullable'],
            'note' => ['nullable', 'string'],
            'prefix_date_note' => ['nullable'],
            'status_proses' => ['nullable', 'string', Rule::in(['PENGAJUAN', 'BERJALAN', 'SELESAI', 'CANCELED'])],
            'file_dokumen' => [
                'nullable',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! $value instanceof UploadedFile) {
                        return;
                    }
                    $ext = strtolower($value->getClientOriginalExtension());
                    if (! in_array($ext, self::ALLOWED_EXTENSIONS, true)) {
                        $fail('File format must be PDF, JPG, PNG, Word, or Excel.');
                    }
                },
            ],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $input = $this->all();
            $docType = strtoupper(trim((string) ($input['doc_type'] ?? 'COOPERATION')));
            $dates = new DateFormatter;
            $invalidDate = false;

            if ($docType === DocType::DRAFTING_REVIEW->value) {
                $invalidDate = (new DraftingPayload($dates))->extract($input)['invalid'];
            } else {
                foreach (['effective_date' => 'effective_date_na', 'expiry_date' => 'expiry_date_na'] as $field => $naField) {
                    if ($this->hasNa($input, $naField)) {
                        continue;
                    }
                    $raw = trim((string) ($input[$field] ?? ''));
                    if ($raw !== '' && $dates->parse($raw) === null) {
                        $invalidDate = true;
                    }
                }
            }

            if ($invalidDate) {
                $validator->errors()->add('doc_type', 'Invalid date format. Please use dd/mm/yyyy.');

                return;
            }

            if ($docType === DocType::COOPERATION->value) {
                $documentNumber = trim((string) ($input['document_number'] ?? ''));
                $customer = trim((string) ($input['customer'] ?? ''));
                $product = trim((string) ($input['product_description'] ?? ''));
                $expiryNa = $this->hasNa($input, 'expiry_date_na');
                $expiry = $dates->parse((string) ($input['expiry_date'] ?? ''));

                if ($documentNumber === '' || $customer === '' || $product === '' || (! $expiryNa && $expiry === null)) {
                    $validator->errors()->add(
                        'cooperation',
                        'For Log of Cooperation Agreement, please complete Document Number, Customer, Product Description, and Expiry Date.'
                    );
                }
            } elseif ($docType === DocType::COMPANY->value) {
                if (trim((string) ($input['document_title'] ?? '')) === '' || trim((string) ($input['issued_by'] ?? '')) === '') {
                    $validator->errors()->add(
                        'company',
                        'For Original Company Document, please complete Document Title and Issued By.'
                    );
                }
            } elseif ($docType === DocType::PRINCIPAL->value) {
                if (trim((string) ($input['document_title'] ?? '')) === ''
                    || trim((string) ($input['issued_by'] ?? '')) === ''
                    || trim((string) ($input['principal_name'] ?? '')) === '') {
                    $validator->errors()->add(
                        'principal',
                        'For Log of Principal Document, please complete Document Title, Issued By, and Principal.'
                    );
                }
            } elseif ($docType === DocType::DRAFTING_REVIEW->value) {
                if (trim((string) ($input['customer'] ?? '')) === '' || trim((string) ($input['product_description'] ?? '')) === '') {
                    $validator->errors()->add(
                        'drafting',
                        'For Log of Requested Drafting or Review, please complete For (Customer Name) and Product.'
                    );
                }
            }

            $parentId = (int) ($input['parent_agreement_id'] ?? 0);
            if ($parentId > 0 && ! Agreement::whereKey($parentId)->where('doc_type', DocType::DRAFTING_REVIEW->value)->exists()) {
                $validator->errors()->add('parent_agreement_id', 'Invalid parent document selected.');
            }
        });
    }

    public function messages(): array
    {
        return [];
    }

    protected function failedValidation(ValidatorContract $validator)
    {
        session()->flash('medquest_flash', [
            'type' => 'error',
            'message' => $validator->errors()->first(),
        ]);

        $exception = $validator->getException();

        throw (new $exception($validator))
            ->errorBag($this->errorBag)
            ->redirectTo($this->getRedirectUrl());
    }

    private function hasNa(array $input, string $key): bool
    {
        return array_key_exists($key, $input) && $input[$key] !== null;
    }
}
