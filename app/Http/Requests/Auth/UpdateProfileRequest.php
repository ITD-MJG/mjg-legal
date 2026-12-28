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

        if (is_string($code = $this->input('kode_singkatan'))) {
            $this->merge(['kode_singkatan' => strtoupper($code)]);
        }
    }

    public function rules(): array
    {
        $id = $this->user()->id;

        $rules = [
            'nama_lengkap' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')->ignore($id)],
            'kode_singkatan' => ['required', 'string', 'min:2', 'max:10', 'alpha_num:ascii', Rule::unique('users', 'kode_singkatan')->ignore($id)],
        ];

        // The password is only changed when a new one is typed; a lone autofilled current password is ignored.
        if ($this->filled('password') || $this->filled('password_confirmation')) {
            $rules['current_password'] = ['required', 'current_password'];
            $rules['password'] = ['required', 'string', 'min:6', 'confirmed'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'nama_lengkap.required' => 'Nama wajib diisi.',
            'nama_lengkap.max' => 'Nama maksimal 120 karakter.',
            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email maksimal 150 karakter.',
            'email.unique' => 'Email sudah digunakan pengguna lain.',
            'kode_singkatan.required' => 'Inisial wajib diisi.',
            'kode_singkatan.min' => 'Inisial minimal 2 karakter.',
            'kode_singkatan.max' => 'Inisial maksimal 10 karakter.',
            'kode_singkatan.alpha_num' => 'Inisial hanya boleh berisi huruf dan angka.',
            'kode_singkatan.unique' => 'Inisial sudah digunakan pengguna lain.',
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'current_password.current_password' => 'Kata sandi saat ini salah.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi baru minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ];
    }

    public function failedValidation(ValidatorContract $validator): void
    {
        Toast::error($validator->errors()->first());

        parent::failedValidation($validator);
    }
}
