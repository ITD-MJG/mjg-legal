<?php

namespace App\Livewire\Auth;

use App\Models\User;
use App\Support\Toast;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.guest')]
#[Title('Sign In')]
class Login extends Component
{
    public string $identitas = '';

    public string $password = '';

    public function mount(): void
    {
        if (Auth::check()) {
            $this->redirectRoute('dashboard.index');
        }
    }

    public function login(): void
    {
        $this->resetErrorBag();

        if (Auth::check()) {
            $this->redirectRoute('dashboard.index');

            return;
        }

        $identitas = trim($this->identitas);
        $password = $this->password;

        if ($identitas === '' || $password === '') {
            Toast::error('Please enter your Email / User Code and Password.');
            $this->addError('identitas', 'Please enter your Email / User Code and Password.');
            $this->redirectRoute('login');

            return;
        }

        $user = User::where('email', $identitas)
            ->orWhereRaw('UPPER(kode_singkatan) = ?', [strtoupper($identitas)])
            ->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            Toast::error('Invalid Email / User Code or Password.');
            $this->addError('identitas', 'Invalid Email / User Code or Password.');
            $this->redirectRoute('login');

            return;
        }

        $status = $user->status ?? 'approved';
        if ($status === 'pending') {
            Toast::error(
                "Your account with code {$user->kode_singkatan} has been registered and is currently under review by the Medquest Team. Please wait for Superadmin approval and check back periodically.",
                'Account Under Review'
            );
            $this->redirectRoute('login');

            return;
        }
        if ($status === 'rejected') {
            Toast::error(
                "Registration for account code {$user->kode_singkatan} was rejected by the Superadmin. Please contact the Medquest administrator.",
                'Account Registration Rejected'
            );
            $this->redirectRoute('login');

            return;
        }

        Auth::login($user);
        session()->regenerate();

        $redirectQuery = [];
        if ($user->departemen_default && $user->departemen_default !== 'ALL') {
            $redirectQuery['dept'] = $user->departemen_default;
        }

        $this->redirectRoute('dashboard.index', $redirectQuery);
    }

    public function render()
    {
        return view('livewire.auth.login');
    }
}
