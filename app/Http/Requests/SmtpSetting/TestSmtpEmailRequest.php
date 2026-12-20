<?php

namespace App\Http\Requests\SmtpSetting;

use App\Support\Toast;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class TestSmtpEmailRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'test_to_email' => ['required', 'email'],
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        Toast::error('Please provide a valid test recipient email address.');

        throw new HttpResponseException(redirect()->route('smtp.settings'));
    }
}
