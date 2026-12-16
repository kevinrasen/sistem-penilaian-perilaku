@php($retry = (int) (method_exists($exception ?? null, 'getHeaders') ? ($exception->getHeaders()['Retry-After'] ?? 60) : 60))
@extends('layouts.app')
@section('page-title', 'Terlalu banyak percobaan')
@section('content')
<section class="profile-content py-4" aria-labelledby="throttle-heading">
    <p class="text-muted mb-2">429 &middot; Percobaan dibatasi</p>
    <h1 id="throttle-heading" class="h3 fw-bold mb-3">Terlalu banyak percobaan</h1>
    <p class="mb-4">Demi keamanan akun, permintaan ini dibatasi sementara. Coba lagi dalam {{ max(1, $retry) }} detik.</p>
    <a class="btn btn-primary" href="{{ auth()->check() ? route('dashboard') : route('login') }}"><i class="bi bi-arrow-left me-2" aria-hidden="true"></i>{{ auth()->check() ? 'Kembali ke Dashboard' : 'Kembali ke Halaman Masuk' }}</a>
</section>
@endsection
