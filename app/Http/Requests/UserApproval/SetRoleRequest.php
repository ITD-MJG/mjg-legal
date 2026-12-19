<?php

namespace App\Http\Requests\UserApproval;

use Illuminate\Foundation\Http\FormRequest;

class SetRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'new_role' => ['nullable', 'string'],
        ];
    }
}
