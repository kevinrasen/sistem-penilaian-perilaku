<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ config('app.name') }} | SIKAP</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
<link href="{{ asset('css/sikap.css') }}?v={{ filemtime(public_path('css/sikap.css')) }}" rel="stylesheet">
</head>
<body>
<nav class="public-nav" aria-label="Navigasi utama"><a href="{{ route('landing') }}" aria-label="SIKAP - Beranda"><x-sikap-brand /></a><a class="btn btn-outline-secondary" href="{{ auth()->check() ? route('dashboard') : route('login') }}">{{ auth()->check() ? 'Dashboard' : 'Login' }}<i class="bi bi-arrow-right ms-3" aria-hidden="true"></i></a></nav>
<main class="landing-hero">
<img src="{{ asset('images/pemkot-bekasi.jpeg') }}" alt="Gedung Pemerintah Kota Bekasi" fetchpriority="high">
<div class="landing-copy"><span class="eyebrow">PEMERINTAH KOTA BEKASI</span><h1>{{ config('app.name') }}</h1><p>Sistem Penilaian Perilaku Pegawai membantu pelaksanaan evaluasi perilaku kerja secara terstruktur di lingkungan perangkat daerah.</p><a class="btn btn-primary" href="{{ auth()->check() ? route('dashboard') : route('login') }}">{{ auth()->check() ? 'Buka Dashboard' : 'Masuk ke Sistem' }}<i class="bi bi-arrow-right ms-3" aria-hidden="true"></i></a></div>
</main>
<footer class="landing-footer"><span>&copy; {{ now('Asia/Jakarta')->year }} BKPSDM Kota Bekasi &middot; Sistem Penilaian Perilaku Pegawai</span><a href="https://kec-jatisampurna.bekasikota.go.id/User/berita_detail/5918" target="_blank" rel="noopener">Foto: Pemerintah Kota Bekasi</a></footer>
</body>
</html>
