<?php

namespace App\Livewire\Auth;

use App\Models\User;
use App\Support\Toast;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.guest', ['split' => true])]
#[Title('Masuk')]
class Login extends Component
{
    public string $identitas = '';

    public string $password = '';

    public bool $remember = false;

    public function mount(): void
    {
        if (Auth::check()) {
            $this->redirectRoute('dashboard.index');
        }
    }

    public function login(): void
    {
        if (Auth::check()) {
            $this->redirectRoute('dashboard.index');

            return;
        }

        $identitas = trim($this->identitas);
        $password = $this->password;

        if ($identitas === '' || $password === '') {
            Toast::error('Masukkan email / kode pengguna dan kata sandi Anda.');
            $this->redirectRoute('login');

            return;
        }

        $user = User::where('email', $identitas)
            ->orWhereRaw('UPPER(kode_singkatan) = ?', [strtoupper($identitas)])
            ->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            Toast::error('Email / kode pengguna atau kata sandi salah.');
            $this->redirectRoute('login');

            return;
        }

        $status = $user->status ?? 'approved';
        if ($status === 'pending') {
            Toast::error(
                "Akun Anda dengan kode {$user->kode_singkatan} sudah terdaftar dan sedang ditinjau oleh tim Medquest. Tunggu persetujuan Superadmin dan periksa kembali secara berkala.",
                'Akun sedang ditinjau'
            );
            $this->redirectRoute('login');

            return;
        }
        if ($status === 'rejected') {
            Toast::error(
                "Pendaftaran akun dengan kode {$user->kode_singkatan} ditolak oleh Superadmin. Hubungi administrator Medquest.",
                'Pendaftaran akun ditolak'
            );
            $this->redirectRoute('login');

            return;
        }

        Auth::login($user, $this->remember);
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
