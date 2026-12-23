<?php

namespace App\Http\Controllers;

use App\Actions\Users\ChangePassword;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Support\Toast;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        if (Auth::check()) {
            return redirect()->route($request->user()->can('manage-user-approvals') ? 'settings.users.index' : 'dashboard.index');
        }

        $this->flash('error', 'Account creation is restricted to Superadmin only.');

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
