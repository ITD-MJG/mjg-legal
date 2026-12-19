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

class UpdateAgreementRequest extends FormRequest
{
    private const ALLOWED_EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx', 'xls', 'xlsx'];

    public function authorize(): bool
    {
        $user = $this->user();
        $agreement = $this->route('agreement');

        if (! $user instanceof User || ! $agreement instanceof Agreement) {
            return false;
        }

        return $user->can('update', $agreement);
    }

    public function rules(): array
    {
        return [
            'doc_type' => ['nullable', 'string', Rule::in(array_column(DocType::cases(), 'value'))],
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
            'expiry_date' => ['nullable', 'string'],
            'effective_date_na' => ['nullable'],
            'expiry_date_na' => ['nullable'],
            'note' => ['nullable', 'string'],
            'created_by_log' => ['nullable', 'string'],
            'append_my_stamp' => ['nullable'],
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
            // drafting review fields are validated in withValidator()
            'requested_date' => ['nullable', 'string'],
            'review_sent_1' => ['nullable', 'string'],
            'review_received_1' => ['nullable', 'string'],
            'review_sent_2' => ['nullable', 'string'],
            'review_received_2' => ['nullable', 'string'],
            'approval_print_date' => ['nullable', 'string'],
            'approval_signed_mjg_date' => ['nullable', 'string'],
            'approval_sent_date' => ['nullable', 'string'],
            'archived_lac_date' => ['nullable', 'string'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $input = $this->all();
            $agreement = $this->route('agreement');
            $docType = $agreement instanceof Agreement
                ? strtoupper(trim((string) $agreement->doc_type))
                : strtoupper(trim((string) ($input['doc_type'] ?? 'COOPERATION')));
            $dates = new DateFormatter;

            if ($docType === DocType::DRAFTING_REVIEW->value) {
                $customer = trim((string) ($input['customer'] ?? ''));
                $product = trim((string) ($input['product_description'] ?? ''));
                if ($customer === '' || $product === '') {
                    $validator->errors()->add('drafting', 'For Log of Requested Drafting or Review, please complete For (Customer Name) and Product.');

                    return;
                }
                if ((new DraftingPayload($dates))->extract($input)['invalid']) {
                    $validator->errors()->add('doc_type', 'Invalid date format in Review / Approval / Archive dates. Please use dd/mm/yyyy.');

                    return;
                }
            } else {
                $effNa = $this->hasNa($input, 'effective_date_na');
                $rawEff = trim((string) ($input['effective_date'] ?? ''));
                if (! $effNa && $rawEff !== '' && $dates->parse($rawEff) === null) {
                    $validator->errors()->add('effective_date', 'Invalid Effective Date format. Please use dd/mm/yyyy.');

                    return;
                }
                $expNa = $this->hasNa($input, 'expiry_date_na');
                $rawExp = trim((string) ($input['expiry_date'] ?? ''));
                if (! $expNa && $rawExp !== '' && $dates->parse($rawExp) === null) {
                    $validator->errors()->add('expiry_date', 'Invalid Expiry Date format. Please use dd/mm/yyyy.');

                    return;
                }
            }

            $rawParent = (int) ($input['parent_agreement_id'] ?? 0);
            if ($rawParent > 0) {
                $exists = Agreement::where('id', $rawParent)
                    ->where('doc_type', DocType::DRAFTING_REVIEW->value)
                    ->exists();
                if (! $exists) {
                    $validator->errors()->add('parent_agreement_id', 'Invalid parent document selected.');
                }
            }
        });
    }

    public function messages(): array
    {
        return [];
    }

    protected function failedValidation(ValidatorContract $validator): void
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
