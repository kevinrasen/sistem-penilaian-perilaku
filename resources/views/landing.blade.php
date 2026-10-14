<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }}</title>
    <style>
        *{box-sizing:border-box}body{margin:0;font-family:Arial,sans-serif;color:#182d25;background:#fff}a{color:inherit;text-decoration:none}nav{min-height:76px;display:flex;justify-content:space-between;align-items:center;gap:20px;padding:20px max(24px,5%);border-bottom:1px solid #dce3df}nav strong{font-size:17px;max-width:70%;overflow-wrap:anywhere}.login{padding:10px 18px;border:1px solid #216a4d;border-radius:6px;color:#216a4d;font-weight:600}.hero{position:relative;min-height:660px;height:calc(100svh - 150px);display:flex;align-items:flex-end;padding:48px max(24px,5%);background:#edf3ef;overflow:hidden}.hero img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;object-position:center 35%}.hero:after{content:'';position:absolute;inset:0;background:linear-gradient(0deg,rgba(10,29,21,.94),rgba(10,29,21,0) 78%)}.intro{position:relative;z-index:1;color:white;max-width:750px}.intro h1{font-size:48px;line-height:1.15;margin:0 0 20px;overflow-wrap:anywhere}.intro p{font-size:18px;line-height:1.7;max-width:640px}.primary{display:inline-flex;align-items:center;gap:24px;background:#f0cf51;color:#182d25;padding:15px 22px;border-radius:6px;font-weight:700;margin-top:14px}.primary:hover{background:#f7dc75}a:focus-visible{outline:3px solid #dba720;outline-offset:4px}footer{padding:28px max(24px,5%);font-size:14px;display:flex;gap:16px;flex-wrap:wrap;justify-content:space-between}footer a{color:#52685c;text-decoration:underline}@media(max-width:600px){.hero{min-height:570px;height:calc(100svh - 170px);padding-bottom:36px}.intro h1{font-size:34px}.intro p{font-size:16px}nav{padding:18px 24px}.login{padding:9px 12px}.hero img{object-position:55% center}}@media(min-width:1700px){.hero{height:calc(100svh - 160px)}}
    </style>
</head>
<body>
<nav aria-label="Navigasi utama"><strong>{{ config('app.name') }}</strong><a class="login" href="{{ auth()->check() ? route('dashboard') : route('login') }}">{{ auth()->check() ? 'Dashboard' : 'Login' }}</a></nav>
<main class="hero">
    <img src="{{ asset('images/pemkot-bekasi.jpeg') }}" alt="Gedung Pemerintah Kota Bekasi" fetchpriority="high">
    <div class="intro"><h1>{{ config('app.name') }}</h1><p>Sistem penilaian perilaku pegawai perangkat daerah Kota Bekasi. Mendukung penilaian yang terstruktur, pemantauan pelaksanaan, dan rekap hasil sebagai bahan evaluasi pengembangan pegawai.</p><a class="primary" href="{{ auth()->check() ? route('dashboard') : route('login') }}">{{ auth()->check() ? 'Buka Dashboard' : 'Masuk ke Sistem' }} <span aria-hidden="true">&rarr;</span></a></div>
</main>
<footer><span>BKPSDM &middot; Pemerintah Kota Bekasi</span><a href="https://kec-jatisampurna.bekasikota.go.id/User/berita_detail/5918" target="_blank" rel="noopener">Foto: Pemerintah Kota Bekasi</a></footer>
</body>
</html>
