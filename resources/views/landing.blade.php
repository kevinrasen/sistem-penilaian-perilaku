<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ config('app.name') }} | SIKAP</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
<link href="{{ asset('css/sikap.css') }}?v={{ filemtime(public_path('css/sikap.css')) }}" rel="stylesheet">
<link href="{{ asset('css/landing.css') }}?v={{ filemtime(public_path('css/landing.css')) }}" rel="stylesheet">
@include('partials.head-meta')
</head>
<body class="landing-page">
<a class="skip-link" href="#landing-content">Langsung ke konten</a>
@include('partials.demo-banner')
<nav class="public-nav" aria-label="Navigasi utama"><a href="{{ route('landing') }}" aria-label="SIKAP - Beranda"><x-sikap-brand /></a><a class="btn btn-outline-secondary" href="{{ auth()->check() ? route('dashboard') : route('login') }}">{{ auth()->check() ? 'Dashboard' : 'Login' }}<i class="bi bi-arrow-right ms-3" aria-hidden="true"></i></a></nav>
<main class="landing-hero" id="landing-content" tabindex="-1">
<div class="landing-photo-scene"><img src="{{ asset('images/bkpsdm-bekasi-hd.jpeg') }}" alt="Panorama pusat Pemerintahan Kota Bekasi" width="1366" height="768" fetchpriority="high"></div>
<div class="landing-copy">
    <span class="eyebrow">SISTEM TERINTEGRASI PEMERINTAH KOTA BEKASI</span>
    <div class="landing-headline"><h1>Penilaian perilaku pegawai</h1><p class="landing-value"> yang lebih <span>objektif.</span></p></div>
    <p>Sistem Penilaian Perilaku Pegawai membantu pelaksanaan evaluasi perilaku kerja secara terstruktur di lingkungan perangkat daerah.</p>
    <div class="landing-actions"><a class="btn btn-primary" href="{{ auth()->check() ? route('dashboard') : route('login') }}">{{ auth()->check() ? 'Buka Dashboard' : 'Masuk ke Sistem' }}<i class="bi bi-arrow-right ms-3" aria-hidden="true"></i></a><span class="landing-assurance">Terstruktur &middot; Terukur &middot; Terintegrasi</span></div>
</div>
<div class="landing-caption"><i class="bi bi-buildings" aria-hidden="true"></i><div><strong>Lintas Perangkat Daerah</strong><span>Satu platform, pemantauan terpusat</span></div></div>
</main>
<section class="landing-features" aria-label="Ringkasan sistem">
    <ol>
        <li><span class="feature-number" aria-hidden="true">01</span><div><h2>Evaluasi 360&deg;</h2><p>Perspektif atasan, rekan sejawat, dan bawahan.</p></div></li>
        <li><span class="feature-number" aria-hidden="true">02</span><div><h2>Monitoring Penilaian</h2><p>Pantau progres setiap OPD dan subunit.</p></div></li>
        <li><span class="feature-number" aria-hidden="true">03</span><div><h2>Data yang Bermakna</h2><p>Visualisasi hasil untuk pengembangan pegawai.</p></div></li>
    </ol>
</section>
<footer class="landing-footer"><span>&copy; {{ now('Asia/Jakarta')->year }} BKPSDM Kota Bekasi</span><span>Sistem Penilaian Perilaku Pegawai &middot; <a href="https://bkpsdm.bekasikota.go.id/" target="_blank" rel="noopener">Foto: BKPSDM Kota Bekasi</a></span></footer>
</body>
</html>
