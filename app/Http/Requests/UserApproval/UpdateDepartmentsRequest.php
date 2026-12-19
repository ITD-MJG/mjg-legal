<?php

namespace App\Http\Requests\UserApproval;

use Illuminate\Foundation\Http\FormRequest;

class UpdateDepartmentsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'departments' => ['nullable', 'array'],
            'departments.*' => ['string'],
        ];
    }
}
