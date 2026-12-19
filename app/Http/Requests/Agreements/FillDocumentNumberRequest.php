<?php

namespace App\Http\Requests\Agreements;

use App\Models\User;
use App\Policies\AgreementPolicy;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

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

    protected function failedValidation(Validator $validator): void
    {
        session()->flash('medquest_flash', [
            'type' => 'error',
            'message' => $validator->errors()->first(),
        ]);

        throw new HttpResponseException(redirect()->back());
    }
}
