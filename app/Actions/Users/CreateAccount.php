<?php

namespace App\Actions\Users;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class CreateAccount
{
    public function execute(array $input, User $actor): User
    {
        if (! $actor->can('manage-user-approvals')) {
            throw new AuthorizationException;
        }

        $nama = trim((string) ($input['nama_lengkap'] ?? ''));
        $kode = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', trim((string) ($input['kode_singkatan'] ?? ''))));
        $departemen = strtoupper(trim((string) ($input['departemen'] ?? 'ALL'))) ?: 'ALL';
        $email = strtolower(trim((string) ($input['email'] ?? '')));
        $password = (string) ($input['password'] ?? '');
        $confirm = (string) ($input['password_confirm'] ?? '');
        $rawRole = strtolower(trim((string) ($input['role'] ?? 'admin')));
        $newRole = in_array($rawRole, ['superadmin', 'admin'], true) ? $rawRole : 'admin';

        if ($nama === '' || $kode === '' || $departemen === '' || $password === '') {
            throw ValidationException::withMessages([
                'nama_lengkap' => ['Full Name, Initial Code, Department, and Password are required.'],
            ]);
        }
        if ($email !== '' && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw ValidationException::withMessages(['email' => ['Invalid Email Address format.']]);
        }
        if (strlen($kode) < 2 || strlen($kode) > 10) {
            throw ValidationException::withMessages(['kode_singkatan' => ['Initial Code must be between 2 and 10 characters.']]);
        }
        if (strlen($password) < 6) {
            throw ValidationException::withMessages(['password' => ['Password must be at least 6 characters.']]);
        }
        if ($password !== $confirm) {
            throw ValidationException::withMessages(['password_confirm' => ['Password confirmation does not match.']]);
        }
        if ($email !== '' && User::whereRaw('LOWER(email) = ?', [$email])->exists()) {
            throw ValidationException::withMessages([
                'email' => ['Email address <strong>'.e($email).'</strong> is already registered.'],
            ]);
        }
        if (User::where('kode_singkatan', $kode)->exists()) {
            throw ValidationException::withMessages([
                'kode_singkatan' => ['Initial code <strong>'.e($kode).'</strong> is already in use.'],
            ]);
        }

        $user = User::create([
            'nama_lengkap' => $nama,
            'kode_singkatan' => $kode,
            'email' => $email !== '' ? $email : null,
            'password' => Hash::make($password),
            'departemen_default' => $departemen,
            'role' => $newRole,
            'status' => 'approved',
        ]);

        $user->assignRole($newRole);

        return $user;
    }
}
