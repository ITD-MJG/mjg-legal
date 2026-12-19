<?php

namespace App\Http\Requests\Import;

use Illuminate\Foundation\Http\FormRequest;

class ConfirmImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'selected_rows' => ['nullable', 'array'],
            'row_doc_type' => ['nullable', 'array'],
            'row_department' => ['nullable', 'array'],
            'row_company' => ['nullable', 'array'],
            'row_status' => ['nullable', 'array'],
            'duplicate_mode' => ['nullable', 'string'],
        ];
    }
}
