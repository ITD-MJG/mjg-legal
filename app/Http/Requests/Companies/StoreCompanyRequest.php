<?php

namespace App\Http\Requests\Companies;

use App\Models\User;
use App\Policies\AgreementPolicy;
use Illuminate\Foundation\Http\FormRequest;

class StoreCompanyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() instanceof User
            && app(AgreementPolicy::class)->manageDepartments($this->user());
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'kode_company' => strtoupper((string) preg_replace('/[^A-Za-z0-9_-]/', '', trim((string) $this->input('kode_company', '')))),
            'nama_company' => trim((string) $this->input('nama_company', '')),
            'deskripsi' => trim((string) $this->input('deskripsi', '')) ?: null,
        ]);
    }

    public function rules(): array
    {
        return [
            'kode_company' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9_-]+$/', 'unique:companies,kode_company'],
            'nama_company' => ['required', 'string', 'max:120'],
            'deskripsi' => ['nullable', 'string', 'max:255'],
        ];
    }
}
