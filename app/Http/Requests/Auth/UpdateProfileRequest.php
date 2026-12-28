<?php

namespace App\Http\Requests\Auth;

use App\Support\Toast;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($email = $this->input('email'))) {
            $this->merge(['email' => strtolower($email)]);
        }
    }

    public function rules(): array
    {
        return [
            'nama_lengkap' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')->ignore($this->user()->id)],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_lengkap.required' => 'Nama wajib diisi.',
            'nama_lengkap.max' => 'Nama maksimal 120 karakter.',
            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email maksimal 150 karakter.',
            'email.unique' => 'Email sudah digunakan pengguna lain.',
        ];
    }

    public function failedValidation(ValidatorContract $validator): void
    {
        Toast::error($validator->errors()->first());

        parent::failedValidation($validator);
    }
}
