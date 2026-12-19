<?php

namespace App\Http\Requests\SmtpSetting;

use Illuminate\Foundation\Http\FormRequest;

class SaveSmtpSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'smtp_enabled' => ['nullable'],
            'smtp_host' => ['nullable', 'string', 'max:150'],
            'smtp_port' => ['nullable', 'integer', 'min:0'],
            'smtp_encryption' => ['nullable', 'string', 'max:20'],
            'smtp_username' => ['nullable', 'string', 'max:150'],
            'smtp_password' => ['nullable', 'string'],
            'sender_name' => ['nullable', 'string', 'max:150'],
            'sender_email' => ['nullable', 'string', 'max:150'],
        ];
    }
}
