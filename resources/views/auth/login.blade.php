@extends('layouts.app')
@section('page-title', 'Login')
@section('content')
<div class="auth-layout">
    <section class="auth-story">
        <span class="eyebrow-line">Pemerintah Kota Bekasi</span>
        <h1>Kinerja tumbuh dari umpan balik yang bermakna.</h1>
        <p>Penilaian perilaku pegawai yang terstruktur untuk mendukung pengembangan aparatur di lingkungan perangkat daerah.</p>
        <div class="info-card"><span class="icon-tile" aria-hidden="true"><i class="bi bi-shield-check"></i></span><div><strong>Sistem Penilaian Perilaku Pegawai</strong><span>BKPSDM &middot; Pemerintah Kota Bekasi</span></div></div>
    </section>
    <section class="auth-form" aria-labelledby="login-heading">
        <span class="auth-kicker">Portal Pegawai</span>
        <h2 id="login-heading">Selamat datang kembali</h2>
        <p class="text-muted mb-4">Masukkan email dan password akun Anda.</p>
        <form method="POST" action="{{ route('login') }}">
            @csrf
            <div class="mb-3"><label for="email" class="form-label">Email</label><input id="email" type="email" class="form-control @error('email') is-invalid @enderror" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" placeholder="nama@bekasi.go.id" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>@error('email')<div id="email-error" class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="mb-4"><label for="password" class="form-label">Kata sandi</label><input id="password" type="password" class="form-control @error('password') is-invalid @enderror" name="password" required autocomplete="current-password" @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>@error('password')<div id="password-error" class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <button type="submit" class="btn btn-primary w-100 py-3">Masuk ke Sistem <i class="bi bi-arrow-right ms-2" aria-hidden="true"></i></button>
        </form>
        <p class="small text-muted mt-4 mb-0">BKPSDM &middot; Pemerintah Kota Bekasi</p>
    </section>
</div>
@endsection
