<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ config('app.name') }} · Penilaian Perilaku Pegawai BKPSDM Kota Bekasi</title>
<meta name="description" content="Sistem penilaian perilaku kerja pegawai Pemerintah Kota Bekasi: penilaian oleh atasan, rekan, dan bawahan, dengan rekap hasil per bidang.">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,600;9..40,700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
<link href="{{ asset('css/sikap.css') }}?v={{ filemtime(public_path('css/sikap.css')) }}" rel="stylesheet">
<link href="{{ asset('css/landing.css') }}?v={{ filemtime(public_path('css/landing.css')) }}" rel="stylesheet">
@include('partials.head-meta')
</head>
<body class="landing-page">
<a class="skip-link" href="#landing-content">Langsung ke konten</a>
@include('partials.demo-banner')
<nav class="public-nav" aria-label="Navigasi utama"><a href="{{ route('landing') }}" aria-label="SIKAP - Beranda"><x-sikap-brand /></a><a class="btn btn-outline-secondary" href="{{ auth()->check() ? route('dashboard') : route('login') }}">{{ auth()->check() ? 'Dashboard' : 'Masuk' }}<i class="bi bi-arrow-right ms-3" aria-hidden="true"></i></a></nav>
<main class="landing-hero" id="landing-content" tabindex="-1">
<div class="landing-copy">
    <span class="eyebrow-line">Penilaian perilaku pegawai &middot; BKPSDM Kota Bekasi</span>
    <div class="landing-headline"><h1>Nilai perilaku kerja rekan, atasan, dan bawahan</h1><p class="landing-value"> <span>dalam satu tempat.</span></p></div>
    <p>Ruang bagi pegawai untuk saling memberi umpan balik, sebagai bekal untuk terus berkembang bersama.</p>
    <div class="landing-actions"><a class="btn btn-primary" href="{{ auth()->check() ? route('dashboard') : route('login') }}">{{ auth()->check() ? 'Buka Dashboard' : 'Masuk dengan akun pegawai' }}<i class="bi bi-arrow-right ms-3" aria-hidden="true"></i></a><span class="landing-assurance">Akun dibuat oleh admin perangkat daerah.</span></div>
</div>
<div class="landing-visual">
    <div class="landing-photo-scene"><img src="{{ asset('images/bkpsdm-bekasi-hd.jpeg') }}" alt="Panorama pusat Pemerintahan Kota Bekasi" width="1366" height="768" fetchpriority="high"><span class="landing-photo-credit">Foto: BKPSDM Kota Bekasi</span></div>
    <div class="landing-caption info-card"><span class="icon-tile" aria-hidden="true"><i class="bi bi-building"></i></span><div><strong>BKPSDM Kota Bekasi</strong><span>Pengelola sistem penilaian perilaku pegawai</span></div></div>
</div>
</main>
<section class="landing-features" aria-label="Ringkasan sistem">
    <ol>
        <li><span class="feature-number" aria-hidden="true">01</span><div><h2>Penilaian 360 derajat</h2><p>Satu pegawai dinilai oleh atasan, rekan sejawat, dan bawahannya.</p></div></li>
        <li><span class="feature-number" aria-hidden="true">02</span><div><h2>Progres terpantau</h2><p>Admin melihat siapa yang sudah dan belum mengisi sebelum periode ditutup.</p></div></li>
        <li><span class="feature-number" aria-hidden="true">03</span><div><h2>Hasil siap dibaca</h2><p>Skor tampil dalam grafik per aspek dan bisa diunduh sebagai rekap.</p></div></li>
    </ol>
</section>
<footer class="landing-footer"><span>&copy; {{ now('Asia/Jakarta')->year }} BKPSDM Kota Bekasi</span><span>Sistem Penilaian Perilaku Pegawai &middot; <a href="https://bkpsdm.bekasikota.go.id/" target="_blank" rel="noopener">Foto: BKPSDM Kota Bekasi</a></span></footer>
</body>
</html>
