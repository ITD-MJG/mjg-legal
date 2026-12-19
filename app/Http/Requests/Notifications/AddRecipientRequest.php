<?php

namespace App\Http\Requests\Notifications;

use Illuminate\Foundation\Http\FormRequest;

class AddRecipientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['email' => ['nullable', 'string'], 'label' => ['nullable', 'string', 'max:120'], 'department' => ['nullable', 'string', 'max:30']];
    }
}
