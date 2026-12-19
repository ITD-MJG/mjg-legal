<?php

namespace App\Http\Requests\UserApproval;

use App\Models\User;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Foundation\Http\FormRequest;

class CreateAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $input = $this->all();
            $nama = trim((string) ($input['nama_lengkap'] ?? ''));
            $kode = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', trim((string) ($input['kode_singkatan'] ?? ''))));
            $departemen = strtoupper(trim((string) ($input['departemen'] ?? 'ALL'))) ?: 'ALL';
            $email = strtolower(trim((string) ($input['email'] ?? '')));
            $password = (string) ($input['password'] ?? '');
            $confirm = (string) ($input['password_confirm'] ?? '');

            if ($nama === '' || $kode === '' || $departemen === '' || $password === '') {
                $validator->errors()->add('nama_lengkap', 'Full Name, Initial Code, Department, and Password are required.');

                return;
            }
            if ($email !== '' && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $validator->errors()->add('email', 'Invalid Email Address format.');

                return;
            }
            if (strlen($kode) < 2 || strlen($kode) > 10) {
                $validator->errors()->add('kode_singkatan', 'Initial Code must be between 2 and 10 characters.');

                return;
            }
            if (strlen($password) < 6) {
                $validator->errors()->add('password', 'Password must be at least 6 characters.');

                return;
            }
            if ($password !== $confirm) {
                $validator->errors()->add('password_confirm', 'Password confirmation does not match.');

                return;
            }
            if ($email !== '' && User::whereRaw('LOWER(email) = ?', [$email])->exists()) {
                $validator->errors()->add('email', 'Email address <strong>'.e($email).'</strong> is already registered.');

                return;
            }
            if (User::where('kode_singkatan', $kode)->exists()) {
                $validator->errors()->add('kode_singkatan', 'Initial code <strong>'.e($kode).'</strong> is already in use.');
            }
        });
    }

    protected function failedValidation(ValidatorContract $validator): void
    {
        session()->flash('medquest_flash', [
            'type' => 'error',
            'message' => $validator->errors()->first(),
        ]);

        $exception = $validator->getException();

        throw (new $exception($validator))
            ->errorBag($this->errorBag)
            ->redirectTo(route('user.approvals', ['tab' => $this->query('tab', 'approved')]));
    }
}
