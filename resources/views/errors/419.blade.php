@extends('layouts.app')
@section('page-title', 'Sesi berakhir')
@section('content')
<section class="profile-content py-4" aria-labelledby="expired-heading">
    <p class="text-muted mb-2">419 &middot; Sesi berakhir</p>
    <h1 id="expired-heading" class="h3 fw-bold mb-3">Halaman sudah kedaluwarsa</h1>
    <p class="mb-4">Formulir ini terlalu lama dibiarkan terbuka sehingga sesinya berakhir. Muat ulang halaman, lalu kirim kembali isian Anda.</p>
    <a class="btn btn-primary" href="{{ auth()->check() ? url()->previous() : route('login') }}"><i class="bi bi-arrow-clockwise me-2" aria-hidden="true"></i>{{ auth()->check() ? 'Muat Ulang Halaman' : 'Masuk Kembali' }}</a>
</section>
@endsection
