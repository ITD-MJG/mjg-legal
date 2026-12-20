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

    public static function normalize(array $data): array
    {
        return [
            'kode_company' => strtoupper((string) preg_replace('/[^A-Za-z0-9_-]/', '', trim((string) ($data['kode_company'] ?? '')))),
            'nama_company' => trim((string) ($data['nama_company'] ?? '')),
            'deskripsi' => trim((string) ($data['deskripsi'] ?? '')) ?: null,
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(self::normalize($this->all()));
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
