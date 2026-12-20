<?php

namespace App\Http\Requests\Departments;

use App\Models\User;
use App\Policies\AgreementPolicy;
use Illuminate\Foundation\Http\FormRequest;

class UpdateDepartmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() instanceof User
            && app(AgreementPolicy::class)->manageDepartments($this->user());
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nama_dept' => trim((string) $this->input('nama_dept', '')),
            'deskripsi' => trim((string) $this->input('deskripsi', '')) ?: null,
        ]);
    }

    public function rules(): array
    {
        return [
            'company_id' => ['nullable', 'integer', 'exists:companies,id'],
            'nama_dept' => ['required', 'string', 'max:120'],
            'deskripsi' => ['nullable', 'string', 'max:255'],
        ];
    }
}
