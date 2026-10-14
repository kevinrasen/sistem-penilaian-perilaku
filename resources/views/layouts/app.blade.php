<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ config('app.name') }}</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Google Fonts: Inter -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8f9fa;
        }
        .navbar {
            box-shadow: 0 4px 6px -1px rgba(0,0,0,.05);
        }
        .navbar-brand {
            white-space: normal;
            max-width: calc(100% - 80px);
        }
        .card {
            border: none;
            border-radius: 8px;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,.05), 0 2px 4px -1px rgba(0,0,0,.03);
            transition: transform 0.2s ease-in-out;
        }
        .card:hover {
            transform: translateY(-2px);
        }
        .table {
            border-radius: 10px;
            overflow: hidden;
            border-collapse: separate;
            border-spacing: 0;
        }
        .table th:first-child { border-top-left-radius: 10px; }
        .table th:last-child { border-top-right-radius: 10px; }
        .table td:first-child { border-bottom-left-radius: 10px; }
        .table td:last-child { border-bottom-right-radius: 10px; }
        
        .btn-primary {
            background-color: #0d6efd;
            border-radius: 8px;
            padding: 8px 20px;
            font-weight: 600;
        }
        
        .hero-bg {
            background: linear-gradient(135deg, #0d6efd 0%, #0a58ca 100%);
            color: white;
            padding: 3rem 0;
            margin-bottom: 2rem;
            border-radius: 0 0 24px 24px;
        }
        .app-sidebar {
            width: 260px !important;
            background: #ffffff !important;
            border-right: 1px solid #dee2e6 !important;
        }
        .sidebar-brand { color: #202b31; text-decoration: none; font-size: 18px; line-height: 1.4; }
        .sidebar-brand i { color: #198754; }
        .sidebar-link {
            display: flex; align-items: center; gap: 12px;
            padding: 11px 14px; color: #46535d; text-decoration: none;
            border-radius: 6px; font-size: 14px; line-height: 1.5;
        }
        .sidebar-link i { width: 20px; flex: 0 0 20px; text-align: center; font-size: 18px; }
        .sidebar-link:hover { background: #f1f4f5; color: #202b31; }
        .sidebar-link.active { background: #e8f3ee; color: #146c43; font-weight: 600; }
        .sidebar-link:focus-visible { outline: 2px solid #198754; outline-offset: 2px; }
        .sidebar-account { overflow-wrap: anywhere; }
        .app-header { background: #ffffff; border-bottom: 1px solid #dee2e6; position: sticky; top: 0; z-index: 1020; }
        .app-header-inner { min-height: 64px; }
        .app-main { padding: 24px 20px; }
        .app-content { max-width: 1440px; margin: 0 auto; min-width: 0; }
        .app-main section, #employee-list { scroll-margin-top: 84px; }
        .app-main .hero-bg { background: #ffffff; color: #202b31; padding: 24px 0; border-radius: 0; border-bottom: 1px solid #dee2e6; }
        .app-main .hero-bg h1 { font-size: 26px; overflow-wrap: anywhere; }
        .app-main .hero-bg .lead { font-size: 16px; }
        .icon-button { width: 40px; height: 40px; padding: 0; display: inline-flex; align-items: center; justify-content: center; }
        .bubble-chart-container { position: relative; height: 400px; width: 100%; }
        .employee-selected > td { background-color: #e8f3ee !important; }
        .dashboard-statistics { background: #ffffff; }
        .admin-data-table { min-width: 960px; }
        .profile-content { max-width: 880px; overflow-wrap: anywhere; }
        .profile-avatar { object-fit: cover; border-radius: 50%; flex-shrink: 0; }
        .avatar-initial { display: inline-flex; align-items: center; justify-content: center; background: #e8f3ee; color: #146c43; font-size: 22px; font-weight: 700; }
        .organization-logo, .organization-placeholder { width: 72px; height: 72px; flex-shrink: 0; object-fit: contain; }
        .organization-placeholder { display: inline-flex; align-items: center; justify-content: center; background: #eef2f4; color: #5a6973; border-radius: 8px; font-size: 32px; }
        .organization-brand { overflow-wrap: anywhere; }
        .question-chart-container { position: relative; height: 550px; min-width: 0; width: 100%; }
        .scale-dot { display: inline-block; width: 10px; height: 10px; border-radius: 50%; margin-right: 6px; }
        @media (min-width: 992px) {
            .app-sidebar { position: fixed; top: 0; left: 0; bottom: 0; height: 100dvh; display: flex; flex-direction: column; z-index: 1030; }
            .app-shell { margin-left: 260px; min-width: 0; }
        }
        @media (max-width: 575px) {
            .bubble-chart-container { height: 320px; }
            .app-main { padding: 20px 12px; }
            .app-main .hero-bg h1 { font-size: 22px; }
        }
    </style>
    @stack('styles')
</head>
<body>

    <aside class="offcanvas-lg offcanvas-start app-sidebar" tabindex="-1" id="appSidebar" aria-labelledby="sidebar-title">
        <div class="d-flex align-items-start justify-content-between gap-2 p-4 border-bottom">
            <a id="sidebar-title" class="sidebar-brand fw-bold" href="{{ Auth::check() ? route('dashboard') : route('login') }}">
                <i class="bi bi-shield-check me-2" aria-hidden="true"></i>{{ config('app.name') }}
            </a>
            <button type="button" class="btn-close d-lg-none flex-shrink-0" data-bs-dismiss="offcanvas" data-bs-target="#appSidebar" aria-label="Tutup navigasi"></button>
        </div>
        <div class="d-flex flex-column flex-grow-1 overflow-auto p-3">
            <nav aria-label="Navigasi utama" class="d-grid gap-1">
                @auth
                    <a class="sidebar-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif>
                        <i class="bi bi-grid-1x2" aria-hidden="true"></i><span>Dashboard</span>
                    </a>
                    @if(Auth::user()->isMonitor())
                        @if(Auth::user()->isSuperAdmin())
                        <a class="sidebar-link {{ request()->routeIs('admin.units.*') ? 'active' : '' }}" href="{{ route('admin.units.index') }}"><i class="bi bi-buildings"></i><span>Perangkat Daerah</span></a>
                        <a class="sidebar-link {{ request()->routeIs('admin.instruments.*') ? 'active' : '' }}" href="{{ route('admin.instruments.index') }}"><i class="bi bi-sliders"></i><span>Manajemen Instrumen</span></a>
                        <a class="sidebar-link {{ request()->routeIs('admin.employees.*') ? 'active' : '' }}" href="{{ route('admin.employees.index') }}"><i class="bi bi-people" aria-hidden="true"></i><span>Manajemen Pegawai</span></a>
                        <a class="sidebar-link {{ request()->routeIs('admin.periods.*') ? 'active' : '' }}" href="{{ route('admin.periods.index') }}"><i class="bi bi-calendar-range" aria-hidden="true"></i><span>Periode Penilaian</span></a>
                        @endif
                        <a class="sidebar-link {{ request()->routeIs('admin.monitoring') ? 'active' : '' }}" href="{{ route('admin.monitoring') }}"><i class="bi bi-list-check" aria-hidden="true"></i><span>Monitoring Penilaian</span></a>

                        <a class="sidebar-link {{ request()->routeIs('admin.visualizations') ? 'active' : '' }}" href="{{ route('admin.visualizations') }}"><i class="bi bi-bullseye" aria-hidden="true"></i><span>Visualisasi Penilaian</span></a>
                        <a class="sidebar-link {{ request()->routeIs('admin.summary') ? 'active' : '' }}" href="{{ route('admin.summary') }}"><i class="bi bi-bar-chart" aria-hidden="true"></i><span>Rekap Nilai Pegawai</span></a>
                        <a class="sidebar-link {{ request()->routeIs('admin.reports') ? 'active' : '' }}" href="{{ route('admin.reports') }}"><i class="bi bi-file-earmark-text" aria-hidden="true"></i><span>Laporan Penilaian</span></a>
                    @else
                        <a class="sidebar-link {{ request()->routeIs('assessment.index') ? 'active' : '' }}" href="{{ route('assessment.index') }}"><i class="bi bi-people" aria-hidden="true"></i><span>Penilaian Pegawai</span></a>
                        @if(request()->routeIs('assessment.create', 'assessment.store'))
                            <a class="sidebar-link active" href="{{ url()->current() }}" aria-current="page"><i class="bi bi-pencil-square" aria-hidden="true"></i><span>Form Penilaian</span></a>
                        @endif
                    @endif
                    <a class="sidebar-link {{ request()->routeIs('profile.edit') ? 'active' : '' }}" href="{{ route('profile.edit') }}"><i class="bi bi-person-circle" aria-hidden="true"></i><span>Profil Saya</span></a>
                    @if(request()->routeIs('profile.show'))
                        <a class="sidebar-link active" href="{{ url()->current() }}"><i class="bi bi-person-vcard" aria-hidden="true"></i><span>Profil Pegawai</span></a>
                    @endif
                @else
                    <a class="sidebar-link active" href="{{ route('login') }}" aria-current="page"><i class="bi bi-box-arrow-in-right" aria-hidden="true"></i><span>Masuk</span></a>
                @endauth
            </nav>
            <div class="mt-auto pt-4">
                @auth
                    <div class="sidebar-account border-top pt-3 px-2 mb-3">
                        <a href="{{ route('profile.edit') }}" class="d-inline-block mb-2" aria-label="Ubah profil saya"><x-avatar :user="Auth::user()" :size="40" /></a>
                        <div class="fw-semibold small">{{ Auth::user()->name }}</div>
                        <div class="small text-muted">{{ Auth::user()->role?->name ?? 'Jabatan belum ditetapkan' }}</div>
                        @if(Auth::user()->department)
                            <div class="small text-muted mt-1">{{ Auth::user()->department->name }}</div>
                        @endif
                    </div>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="sidebar-link text-danger border-0 bg-transparent w-100"><i class="bi bi-box-arrow-right" aria-hidden="true"></i><span>Keluar</span></button>
                    </form>
                @endauth
                <div class="small text-muted px-2 mt-3">{{ Auth::user()?->workUnit?->name ?? 'BKPSDM' }}<br>Kota Bekasi</div>
            </div>
        </div>
    </aside>

    <div class="app-shell">
        <header class="app-header">
            <div class="app-header-inner d-flex align-items-center gap-3 px-3 px-lg-4">
                <button class="btn btn-outline-secondary icon-button d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#appSidebar" aria-controls="appSidebar" aria-label="Buka navigasi" title="Buka navigasi"><i class="bi bi-list fs-4" aria-hidden="true"></i></button>
                <span class="fw-semibold">@yield('page-title', request()->routeIs('assessment.create', 'assessment.store') ? 'Form Penilaian' : (Auth::check() ? 'Dashboard' : 'Masuk'))</span>
                @auth
                    <span class="ms-auto small text-muted d-none d-sm-block">{{ Auth::user()->role?->name }}</span>
                @endauth
            </div>
        </header>
    <main class="app-main" id="main-content">
        <div class="app-content">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
                    <i class="bi bi-check-circle me-2"></i> {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
                    <i class="bi bi-exclamation-triangle me-2"></i> {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @yield('content')
        </div>
    </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        (() => {
            const sidebar = document.getElementById('appSidebar');
            const links = [...sidebar.querySelectorAll('nav a')];
            const updateActive = () => {
                const current = window.location.pathname;
                links.forEach(link => {
                    const destination = new URL(link.href);
                    const active = destination.pathname === current || (['/admin/employees', '/admin/periods', '/admin/units', '/admin/instruments'].includes(destination.pathname) && current.startsWith(destination.pathname + '/'));
                    link.classList.toggle('active', active);
                    if (active) link.setAttribute('aria-current', 'page');
                    else link.removeAttribute('aria-current');
                });
            };
            links.forEach(link => link.addEventListener('click', () => {
                if (window.innerWidth < 992) bootstrap.Offcanvas.getInstance(sidebar)?.hide();
            }));
            window.addEventListener('hashchange', updateActive);
            updateActive();
        })();
    </script>
    @stack('scripts')
</body>
</html>
