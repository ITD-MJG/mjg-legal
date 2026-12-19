<?php

namespace App\Http\Requests\Agreements;

use App\Models\User;
use App\Policies\AgreementPolicy;
use Illuminate\Foundation\Http\FormRequest;

class FillDocumentNumberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() instanceof User
            && app(AgreementPolicy::class)->fillDocumentNumber($this->user());
    }

    public function rules(): array
    {
        return [
            'document_number' => ['nullable', 'string'],
        ];
    }
}
