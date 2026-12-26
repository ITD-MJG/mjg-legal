<?php

namespace App\Actions\Users;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class ChangePassword
{
    public function execute(User $user, string $current, string $new): void
    {
        if (! Hash::check($current, (string) $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => ['Kata sandi saat ini salah.'],
            ]);
        }

        if (strlen($new) < 6) {
            throw ValidationException::withMessages([
                'new_password' => ['Kata sandi baru minimal 6 karakter.'],
            ]);
        }

        $user->update(['password' => $new]);
    }
}
