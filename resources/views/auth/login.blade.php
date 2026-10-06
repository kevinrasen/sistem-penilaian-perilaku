@extends('layouts.app')

@section('content')
<div class="row justify-content-center mt-5">
    <div class="col-md-5">
        <div class="text-center mb-4">
            <div class="bg-primary text-white d-inline-flex p-3 rounded-circle mb-3 shadow">
                <i class="bi bi-person-circle fs-1"></i>
            </div>
            <h2 class="fw-bold">Sign In</h2>
            <p class="text-muted">Masukkan email dan password untuk melanjutkan</p>
        </div>

        <div class="card shadow-lg border-0">
            <div class="card-body p-5">
                <form method="POST" action="{{ route('login') }}">
                    @csrf

                    <div class="mb-4">
                        <label for="email" class="form-label fw-semibold text-secondary">Email Address</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0"><i class="bi bi-envelope"></i></span>
                            <input id="email" type="email" class="form-control border-start-0 ps-0 bg-light @error('email') is-invalid @enderror" name="email" value="{{ old('email') }}" required autofocus placeholder="nama@bekasi.go.id">
                        </div>
                        @error('email')
                            <span class="text-danger small mt-1 d-block">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="mb-4">
                        <label for="password" class="form-label fw-semibold text-secondary">Password</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0"><i class="bi bi-lock"></i></span>
                            <input id="password" type="password" class="form-control border-start-0 ps-0 bg-light @error('password') is-invalid @enderror" name="password" required placeholder="••••••••">
                        </div>
                    </div>

                    <div class="d-grid mt-5">
                        <button type="submit" class="btn btn-primary btn-lg shadow-sm">
                            Masuk <i class="bi bi-arrow-right-short ms-1"></i>
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <div class="text-center mt-4 text-muted small">
            &copy; {{ date('Y') }} DISKOMINFOSTANDI Kota Bekasi.
        </div>
    </div>
</div>
@endsection
