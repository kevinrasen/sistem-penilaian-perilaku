@extends('layouts.app')
@section('page-title', 'Halaman tidak ditemukan')
@section('content')
<section class="profile-content py-4" aria-labelledby="notfound-heading">
    <p class="text-muted mb-2">404 &middot; Tidak ditemukan</p>
    <h1 id="notfound-heading" class="h3 fw-bold mb-3">Halaman tidak ditemukan</h1>
    <p class="mb-4">Alamat yang Anda buka tidak ada atau sudah dipindahkan. Periksa kembali tautannya, atau kembali ke halaman utama.</p>
    <a class="btn btn-primary" href="{{ auth()->check() ? route('dashboard') : route('landing') }}"><i class="bi bi-arrow-left me-2" aria-hidden="true"></i>{{ auth()->check() ? 'Kembali ke Dashboard' : 'Kembali ke Beranda' }}</a>
</section>
@endsection
