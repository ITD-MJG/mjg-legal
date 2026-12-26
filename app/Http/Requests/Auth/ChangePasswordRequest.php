<?php

namespace App\Http\Requests\Auth;

use App\Support\Toast;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;

class ChangePasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'current_password' => ['nullable', 'string'],
            'new_password' => ['nullable', 'string'],
            'confirm_password' => ['nullable', 'string'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $current = (string) $this->input('current_password', '');
            $new = (string) $this->input('new_password', '');
            $confirm = (string) $this->input('confirm_password', '');
            $user = $this->user();

            if ($current === '' || $new === '' || $confirm === '') {
                $validator->errors()->add('current_password', 'Isi kata sandi saat ini, kata sandi baru, dan konfirmasi kata sandi baru.');
            } elseif ($user === null || ! Hash::check($current, (string) $user->password)) {
                $validator->errors()->add('current_password', 'Kata sandi saat ini salah.');
            } elseif (strlen($new) < 6) {
                $validator->errors()->add('new_password', 'Kata sandi baru minimal 6 karakter.');
            } elseif ($new !== $confirm) {
                $validator->errors()->add('confirm_password', 'Konfirmasi kata sandi baru tidak cocok.');
            }
        });
    }

    public function messages(): array
    {
        return [];
    }

    public function failedValidation(ValidatorContract $validator): void
    {
        Toast::error($validator->errors()->first());

        $exception = $validator->getException();
        throw (new $exception($validator))
            ->errorBag($this->errorBag)
            ->redirectTo($this->getRedirectUrl());
    }
}
