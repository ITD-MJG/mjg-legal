<?php

namespace App\Http\Controllers;

use App\Actions\Users\ChangePassword;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Http\Requests\Auth\UpdateProfileRequest;
use App\Support\Toast;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        if (Auth::check()) {
            return redirect()->route($request->user()->can('view-any-users') ? 'settings.users.index' : 'dashboard.index');
        }

        $this->flash('error', 'Pembuatan akun hanya dapat dilakukan oleh Superadmin.');

        return redirect()->route('login');
    }

    public function registerPending(Request $request)
    {
        return view('auth.register-pending', [
            'pendingInfo' => session('registered_pending'),
        ]);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $this->flash('success', 'Anda sudah keluar.');

        return redirect()->route('login');
    }

    public function changePassword(ChangePasswordRequest $request, ChangePassword $action)
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        $action->execute(
            $request->user(),
            (string) $request->input('current_password', ''),
            (string) $request->input('new_password', '')
        );

        $this->flash('success', 'Kata sandi berhasil diperbarui.');

        return redirect()->back();
    }

    public function updateProfile(UpdateProfileRequest $request)
    {
        $request->user()->update($request->validated());

        $this->flash('success', 'Profil berhasil diperbarui.');

        return redirect()->back();
    }

    private function flash(string $type, string $message): void
    {
        Toast::flash($type, $message);
    }
}
