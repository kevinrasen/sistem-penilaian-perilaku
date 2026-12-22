<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('page-title', 'SIKAP') | {{ config('app.name') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,600;9..40,700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="{{ asset('css/sikap.css') }}?v={{ filemtime(public_path('css/sikap.css')) }}" rel="stylesheet">
    @include('partials.head-meta')
    @stack('styles')
</head>
<body>
<a class="skip-link" href="#main-content">Langsung ke konten</a>
@auth
    <aside class="offcanvas-lg offcanvas-start app-sidebar" tabindex="-1" id="appSidebar" aria-labelledby="sidebar-title">
        <div class="sidebar-heading d-flex justify-content-between align-items-center gap-2">
            <a id="sidebar-title" href="{{ route('dashboard') }}" aria-label="SIKAP - Dashboard"><x-sikap-brand /></a>
            <button type="button" class="btn-close d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#appSidebar" aria-label="Tutup navigasi"></button>
        </div>
        <nav class="sidebar-nav" aria-label="Navigasi utama">
            <span class="sidebar-section">Utama</span>
            <a class="sidebar-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}"><i class="bi bi-grid"></i><span>Dashboard</span></a>
            @if(auth()->user()->isMonitor())
                <a class="sidebar-link {{ request()->routeIs('admin.units.*') ? 'active' : '' }}" href="{{ route('admin.units.index') }}"><i class="bi bi-buildings"></i><span>{{ auth()->user()->isSuperAdmin() ? 'Perangkat Daerah' : 'Bidang' }}</span></a>
                <a class="sidebar-link {{ request()->routeIs('admin.employees.*') || (request()->routeIs('profile.show') && request()->route('user')?->isNot(auth()->user())) ? 'active' : '' }}" href="{{ route('admin.employees.index') }}"><i class="bi bi-people"></i><span>Data Pegawai</span></a>
            @endif
            <span class="sidebar-section">Penilaian</span>
            @if(auth()->user()->isMonitor())
                <a class="sidebar-link {{ request()->routeIs('admin.instruments.*') ? 'active' : '' }}" href="{{ route('admin.instruments.index') }}"><i class="bi bi-journal-text"></i><span>Instrumen Penilaian</span></a>
                <a class="sidebar-link {{ request()->routeIs('admin.periods.*') ? 'active' : '' }}" href="{{ route('admin.periods.index') }}"><i class="bi bi-calendar-range"></i><span>Periode Penilaian</span></a>
                <a class="sidebar-link {{ request()->routeIs('admin.monitoring') ? 'active' : '' }}" href="{{ route('admin.monitoring') }}"><i class="bi bi-list-check"></i><span>Monitoring Penilaian</span></a>
                <span class="sidebar-section">Hasil</span>
                <a class="sidebar-link {{ request()->routeIs('admin.visualizations') ? 'active' : '' }}" href="{{ route('admin.visualizations') }}"><i class="bi bi-bar-chart"></i><span>Visualisasi Penilaian</span></a>
                <a class="sidebar-link {{ request()->routeIs('admin.summary', 'admin.reports') ? 'active' : '' }}" href="{{ route('admin.summary') }}"><i class="bi bi-table"></i><span>Laporan Penilaian</span></a>
                <span class="sidebar-section">Pengendalian</span>
                <a class="sidebar-link {{ request()->routeIs('admin.activity') ? 'active' : '' }}" href="{{ route('admin.activity') }}"><i class="bi bi-journal-check"></i><span>Log Aktivitas</span></a>
            @else
                {{-- Form penilaian dan profil rekan adalah halaman turunan dari Penilaian Perilaku, jadi menu induknya yang disorot. --}}
                <a class="sidebar-link {{ request()->routeIs('assessment.index', 'assessment.create', 'assessment.store') || (request()->routeIs('profile.show') && request()->route('user')?->isNot(auth()->user())) ? 'active' : '' }}" href="{{ route('assessment.index') }}"><i class="bi bi-people"></i><span>Penilaian Perilaku</span></a>
                <a class="sidebar-link {{ request()->routeIs('assessment.history') ? 'active' : '' }}" href="{{ route('assessment.history') }}"><i class="bi bi-clock-history"></i><span>Riwayat Penilaian</span></a>
                @if(auth()->user()->canViewReports())
                    <span class="sidebar-section">Hasil</span>
                    <a class="sidebar-link {{ request()->routeIs('admin.visualizations') ? 'active' : '' }}" href="{{ route('admin.visualizations') }}"><i class="bi bi-bar-chart"></i><span>Visualisasi Penilaian</span></a>
                    <a class="sidebar-link {{ request()->routeIs('admin.summary', 'admin.reports') ? 'active' : '' }}" href="{{ route('admin.summary') }}"><i class="bi bi-table"></i><span>Laporan Penilaian</span></a>
                @endif
            @endif
            <span class="sidebar-section">Akun</span>
            <a class="sidebar-link {{ request()->routeIs('profile.edit') || (request()->routeIs('profile.show') && request()->route('user')?->is(auth()->user())) ? 'active' : '' }}" href="{{ route('profile.edit') }}"><i class="bi bi-person-circle"></i><span>Profil Saya</span></a>
        </nav>
        <div class="sidebar-footer">
            <div class="sidebar-account">
                <a href="{{ route('profile.edit') }}" aria-label="Ubah profil saya"><x-avatar :user="auth()->user()" :size="36" /></a>
                <div class="sidebar-account-copy"><strong>{{ auth()->user()->name }}</strong><small>{{ auth()->user()->role?->name }}</small></div>
                <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="icon-button" title="Keluar" aria-label="Keluar"><i class="bi bi-box-arrow-right"></i></button></form>
            </div>
        </div>
    </aside>
@endauth
<div class="app-shell {{ auth()->check() ? '' : 'guest-shell' }}">
    @include('partials.demo-banner')
    @auth
        <header class="app-header"><div class="app-header-inner">
            <button class="btn btn-outline-secondary icon-button d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#appSidebar" aria-controls="appSidebar" aria-label="Buka navigasi" title="Buka navigasi"><i class="bi bi-list fs-4"></i></button>
            <span class="breadcrumb-label">{{ match (true) {
                request()->routeIs('dashboard', 'admin.employees.*', 'admin.units.*') => 'Utama',
                request()->routeIs('admin.visualizations', 'admin.summary', 'admin.summary.export', 'admin.reports') => 'Hasil',
                request()->routeIs('admin.activity') => 'Pengendalian',
                request()->routeIs('profile.edit') || (request()->routeIs('profile.show') && request()->route('user')?->is(auth()->user())) => 'Akun',
                default => 'Penilaian',
            } }} / @yield('page-title', 'Dashboard')</span>
            <span class="date-chip d-none d-sm-block"><i class="bi bi-calendar3 me-2"></i>{{ now('Asia/Jakarta')->locale('id')->translatedFormat('d F Y') }}</span>
        </div></header>
    @else
        <nav class="public-nav" aria-label="Navigasi utama"><a href="{{ route('landing') }}" aria-label="SIKAP - Beranda"><x-sikap-brand /></a><a class="btn btn-outline-secondary" href="{{ route('landing') }}"><i class="bi bi-arrow-left me-2"></i>Beranda</a></nav>
    @endauth
    <main class="app-main" id="main-content" tabindex="-1"><div class="app-content">
        @if(session('success'))<div class="alert alert-success alert-dismissible fade show" role="alert"><i class="bi bi-check-circle me-2"></i>{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup pemberitahuan"></button></div>@endif
        @if(session('error'))<div class="alert alert-danger alert-dismissible fade show" role="alert"><i class="bi bi-exclamation-triangle me-2"></i>{{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup pemberitahuan"></button></div>@endif
        @yield('content')
    </div></main>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.querySelectorAll('.sidebar-link.active').forEach(link => link.setAttribute('aria-current', 'page'));
document.querySelectorAll('.table-responsive').forEach(region => {
    region.tabIndex = 0;
    region.setAttribute('role', 'region');
    if (!region.hasAttribute('aria-labelledby') && !region.hasAttribute('aria-label')) region.setAttribute('aria-label', 'Tabel ' + document.title.split('|')[0].trim());
});
document.querySelectorAll('.sidebar-nav a').forEach(link => link.addEventListener('click', () => {
    if (innerWidth < 992 && window.bootstrap) bootstrap.Offcanvas.getInstance(document.getElementById('appSidebar'))?.hide();
}));
</script>
@stack('scripts')
</body>
</html>
