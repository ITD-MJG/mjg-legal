<?php

namespace App\Http\Requests\Auth;

use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'identitas' => ['required', 'string'],
            'password' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [];
    }

    public function failedValidation(ValidatorContract $validator): void
    {
        session()->flash('medquest_flash', [
            'type' => 'error',
            'message' => 'Please enter your Email / User Code and Password.',
        ]);

        $exception = $validator->getException();
        throw (new $exception($validator))
            ->errorBag($this->errorBag)
            ->redirectTo(route('login'));
    }
}
