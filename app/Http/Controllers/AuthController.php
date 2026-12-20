<?php

namespace App\Http\Controllers;

use App\Actions\Users\ChangePassword;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Support\Toast;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;

class AuthController extends Controller
{
    public function showLogin(Request $request)
    {
        if (Auth::check()) {
            return redirect()->route('agreements.index');
        }

        return Inertia::render('Auth/Login');
    }

    public function login(LoginRequest $request)
    {
        if (Auth::check()) {
            return redirect()->route('agreements.index');
        }

        $identitas = trim((string) $request->input('identitas', ''));
        $password = (string) $request->input('password', '');

        $user = User::where('email', $identitas)
            ->orWhereRaw('UPPER(kode_singkatan) = ?', [strtoupper($identitas)])
            ->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            $this->flash('error', 'Invalid Email / User Code or Password.');

            return redirect()->route('login');
        }

        $status = $user->status ?? 'approved';
        if ($status === 'pending') {
            Toast::error(
                "Your account with code {$user->kode_singkatan} has been registered and is currently under review by the Medquest Team. Please wait for Superadmin approval and check back periodically.",
                'Account Under Review'
            );

            return redirect()->route('login');
        }
        if ($status === 'rejected') {
            Toast::error(
                "Registration for account code {$user->kode_singkatan} was rejected by the Superadmin. Please contact the Medquest administrator.",
                'Account Registration Rejected'
            );

            return redirect()->route('login');
        }

        Auth::login($user);
        $request->session()->regenerate();

        $redirectQuery = [];
        if ($user->departemen_default && $user->departemen_default !== 'ALL') {
            $redirectQuery['dept'] = $user->departemen_default;
        }

        return redirect()->route('agreements.index', $redirectQuery);
    }

    public function register(Request $request)
    {
        if (Auth::check()) {
            return redirect()->route($request->user()->isPrivileged() ? 'user.approvals' : 'agreements.index');
        }

        $this->flash('error', 'Account creation is restricted to Superadmin only.');

        return redirect()->route('login');
    }

    public function registerPending(Request $request)
    {
        return Inertia::render('Auth/RegisterPending', [
            'pendingInfo' => session('registered_pending'),
        ]);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $this->flash('success', 'You have been signed out.');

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

        $this->flash('success', 'Password updated successfully.');

        return redirect()->back();
    }

    private function flash(string $type, string $message): void
    {
        Toast::flash($type, $message);
    }
}
