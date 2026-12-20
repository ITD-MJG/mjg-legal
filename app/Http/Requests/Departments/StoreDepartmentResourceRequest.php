<?php

namespace App\Http\Requests\Departments;

use App\Models\User;
use App\Policies\AgreementPolicy;
use Illuminate\Foundation\Http\FormRequest;

class StoreDepartmentResourceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() instanceof User
            && app(AgreementPolicy::class)->manageDepartments($this->user());
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'kode_dept' => strtoupper((string) preg_replace('/[^A-Za-z0-9_-]/', '', trim((string) $this->input('kode_dept', '')))),
            'nama_dept' => trim((string) $this->input('nama_dept', '')),
            'deskripsi' => trim((string) $this->input('deskripsi', '')) ?: null,
        ]);
    }

    public function rules(): array
    {
        return [
            'company_id' => ['nullable', 'integer', 'exists:companies,id'],
            'kode_dept' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9_-]+$/', 'unique:departments,kode_dept'],
            'nama_dept' => ['required', 'string', 'max:120'],
            'deskripsi' => ['nullable', 'string', 'max:255'],
        ];
    }
}
