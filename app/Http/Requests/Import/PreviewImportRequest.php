<?php

namespace App\Http\Requests\Import;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class PreviewImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'excel_file' => [
                'required',
                'file',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $ext = strtolower((string) $value?->getClientOriginalExtension());
                    if (! in_array($ext, ['xlsx', 'csv'], true)) {
                        $fail('Please select a valid Excel (.xlsx) or CSV (.csv) file to upload.');
                    }
                },
            ],
            'doc_type_mode' => ['nullable', 'string'],
            'default_dept' => ['nullable', 'string'],
            'status_mode' => ['nullable', 'string'],
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        session()->flash('medquest_flash', [
            'type' => 'error',
            'message' => $validator->errors()->first() ?: 'Please select a valid Excel (.xlsx) or CSV (.csv) file to upload.',
        ]);

        throw new HttpResponseException(redirect()->route('import.index'));
    }
}
