<?php

namespace App\Http\Requests\Companies;

use App\Models\User;
use App\Policies\AgreementPolicy;
use Illuminate\Foundation\Http\FormRequest;

class UpdateCompanyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() instanceof User
            && app(AgreementPolicy::class)->manageDepartments($this->user());
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nama_company' => trim((string) $this->input('nama_company', '')),
            'deskripsi' => trim((string) $this->input('deskripsi', '')) ?: null,
        ]);
    }

    public function rules(): array
    {
        return [
            'nama_company' => ['required', 'string', 'max:120'],
            'deskripsi' => ['nullable', 'string', 'max:255'],
        ];
    }
}
