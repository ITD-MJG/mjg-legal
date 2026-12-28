<?php

namespace App\Http\Requests\Agreements;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class StoreDepartmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() instanceof User
            && $this->user()->can('create-departments');
    }

    public function rules(): array
    {
        return [
            'kode_dept' => ['nullable', 'string', 'max:30'],
            'nama_dept' => ['nullable', 'string', 'max:120'],
        ];
    }
}
