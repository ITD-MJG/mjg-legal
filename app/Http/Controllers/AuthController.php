<?php

namespace App\Http\Controllers;

use App\Models\User;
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

    public function login(Request $request)
    {
        if (Auth::check()) {
            return redirect()->route('agreements.index');
        }

        $identitas = trim((string) $request->input('identitas', ''));
        $password  = (string) $request->input('password', '');

        if ($identitas === '' || $password === '') {
            set_flash('error', 'Please enter your Email / User Code and Password.');
            return redirect()->route('login');
        }

        $user = User::where('email', $identitas)
            ->orWhere('kode_singkatan', strtoupper($identitas))
            ->first();

        if (!$user || !Hash::check($password, $user->password)) {
            set_flash('error', 'Invalid Email / User Code or Password.');
            return redirect()->route('login');
        }

        $status = $user->status ?? 'approved';
        if ($status === 'pending') {
            set_flash('error', '<div class="fw-bold mb-1"><i class="fas fa-hourglass-half me-1 text-warning"></i> Account Under Review</div>Your account with code <strong>' . e($user->kode_singkatan) . '</strong> has been registered and is <strong>currently under review by the Medquest Team</strong>.<br><span class="small opacity-85">Please wait for Superadmin approval and check back periodically.</span>');
            return redirect()->route('login');
        }
        if ($status === 'rejected') {
            set_flash('error', '<div class="fw-bold mb-1"><i class="fas fa-times-circle me-1 text-danger"></i> Account Registration Rejected</div>Registration for account code <strong>' . e($user->kode_singkatan) . '</strong> was rejected by the Superadmin. Please contact the Medquest administrator.');
            return redirect()->route('login');
        }

        Auth::login($user);
        $request->session()->regenerate();

        set_flash('success', 'Welcome back, <strong>' . e($user->nama_lengkap) . ' (' . e($user->kode_singkatan) . ')</strong>!');
        $redirectQuery = [];
        if ($user->departemen_default && $user->departemen_default !== 'ALL') {
            $redirectQuery['dept'] = $user->departemen_default;
        }

        return redirect()->route('agreements.index', $redirectQuery);
    }

    public function register(Request $request)
    {
        if (Auth::check()) {
            return redirect()->route(is_superadmin() ? 'user.approvals' : 'agreements.index');
        }

        set_flash('error', 'Account creation is restricted to Superadmin only.');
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
        set_flash('success', 'You have been signed out.');
        return redirect()->route('login');
    }

    public function changePassword(Request $request)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $userModel = Auth::user();
        $currentPassword = (string) $request->input('current_password', '');
        $newPassword     = (string) $request->input('new_password', '');
        $confirmPassword = (string) $request->input('confirm_password', '');

        if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
            set_flash('error', 'Please fill in Current Password, New Password, and Confirm New Password.');
        } elseif (!Hash::check($currentPassword, (string) $userModel->password)) {
            set_flash('error', 'Current password is incorrect.');
        } elseif (strlen($newPassword) < 6) {
            set_flash('error', 'New password must be at least 6 characters.');
        } elseif ($newPassword !== $confirmPassword) {
            set_flash('error', 'New password confirmation does not match.');
        } else {
            $userModel->update(['password' => Hash::make($newPassword)]);
            set_flash('success', 'Password updated successfully.');
        }

        return redirect()->back();
    }
}
