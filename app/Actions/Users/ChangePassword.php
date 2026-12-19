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
                'current_password' => ['Current password is incorrect.'],
            ]);
        }

        if (strlen($new) < 6) {
            throw ValidationException::withMessages([
                'new_password' => ['New password must be at least 6 characters.'],
            ]);
        }

        $user->update(['password' => $new]);
    }
}
