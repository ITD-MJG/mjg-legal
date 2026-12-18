@extends('layouts.app')

@section('content')
<div class="auth-wrapper">
    <div class="auth-card">
        <div class="auth-card-header">
            <div class="d-inline-block mb-2">
                <img src="<?= base_url('assets/img/logo_medquest.png') ?>" alt="Medquest" style="height:34px;">
            </div>
            <h4 class="fw-bold mb-0" style="letter-spacing:0.5px;">Legal Document System Monitoring</h4>
        </div>

        <div class="p-4 p-md-4">
            <form method="POST" action="<?= base_url('?page=login') ?>">
                @csrf
                <div class="mb-3">
                    <label class="form-label fw-semibold">Email / User Code</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="fas fa-user-tag text-primary"></i></span>
                        <input type="text" name="identitas" class="form-control" placeholder="Enter your email or user code..." required autofocus>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Password</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="fas fa-lock text-primary"></i></span>
                        <input type="password" name="password" class="form-control" placeholder="Enter your password..." required>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100 fw-bold py-2 mt-1">
                    <i class="fas fa-sign-in-alt me-1"></i> Sign In
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
