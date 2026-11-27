@extends('layouts.app')
@section('page-title', 'Akses tidak tersedia')
@section('content')
<section class="profile-content py-4" aria-labelledby="access-heading">
    <p class="text-muted mb-2">403 &middot; Akses dibatasi</p>
    <h1 id="access-heading" class="h3 fw-bold mb-3">Akses tidak tersedia</h1>
    <p class="mb-4">Akun Anda tidak memiliki akses ke halaman atau data ini.</p>
    <a class="btn btn-primary" href="{{ auth()->check() ? route('dashboard') : route('login') }}"><i class="bi bi-arrow-left me-2" aria-hidden="true"></i>{{ auth()->check() ? 'Kembali ke Dashboard' : 'Masuk ke Sistem' }}</a>
</section>
@endsection
