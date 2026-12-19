<?php

namespace App\Http\Requests\Auth;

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
                $validator->errors()->add('current_password', 'Please fill in Current Password, New Password, and Confirm New Password.');
            } elseif ($user === null || ! Hash::check($current, (string) $user->password)) {
                $validator->errors()->add('current_password', 'Current password is incorrect.');
            } elseif (strlen($new) < 6) {
                $validator->errors()->add('new_password', 'New password must be at least 6 characters.');
            } elseif ($new !== $confirm) {
                $validator->errors()->add('confirm_password', 'New password confirmation does not match.');
            }
        });
    }

    public function messages(): array
    {
        return [];
    }

    public function failedValidation(ValidatorContract $validator): void
    {
        session()->flash('medquest_flash', [
            'type' => 'error',
            'message' => $validator->errors()->first(),
        ]);

        $exception = $validator->getException();
        throw (new $exception($validator))
            ->errorBag($this->errorBag)
            ->redirectTo($this->getRedirectUrl());
    }
}
