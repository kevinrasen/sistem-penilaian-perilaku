@extends('layouts.app')
@section('page-title','Visualisasi Penilaian')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/visualizations.css') }}?v={{ filemtime(public_path('css/visualizations.css')) }}">
@endpush
@section('content')
@php
    $profile = $visualization['profile'];
    $benchmark = $visualization['benchmark'];
    $compare = $visualization['compare'];
    $profileLabel = $selectedEmployee ? ($employees->firstWhere('id', $selectedEmployee)?->name ?? 'Pegawai terpilih') : (request('department') ? ($departments->firstWhere('id', (int) request('department'))?->name ?? 'Bidang terpilih') : 'Seluruh Pegawai');
    $categoryLabels = ['low' => 'Rendah', 'middle' => 'Menengah', 'high' => 'Tinggi', 'unavailable' => 'Belum tersedia'];
    $score = fn ($value) => $value === null ? '-' : number_format($value, 2, ',', '.');
    // Posisi pada rentang skala instrumen (bukan dari nol), dibatasi 0-100%.
    $position = fn ($value) => $value === null ? 0 : round(min(100, max(0, ($value - $version->scale_min) / max(1, $version->scale_max - $version->scale_min) * 100)), 2);
    $previousById = $previousProfile ? $previousProfile['aspects']->keyBy('id') : collect();
    $delta = function ($current, $previous) {
        if ($current === null || $previous === null) {
            return null;
        }
        $value = round($current - $previous, 2);

        return ['value' => $value, 'label' => ($value > 0 ? '▲ ' : ($value < 0 ? '▼ ' : '')).number_format(abs($value), 2, ',', '.'), 'text' => $value > 0 ? 'naik' : ($value < 0 ? 'turun' : 'tetap')];
    };
    $aspectRows = $profile['aspects']->sortByDesc(fn ($aspect) => $aspect['average_score'] ?? -INF)->values();
    $assessedCount = $summaries->filter(fn ($summary) => $summary['evaluator_count'] > 0)->count();
    $isOpen = $selectedPeriod && $selectedPeriod->status === 'open' && ! $selectedPeriod->is_legacy;
    $completedTasks = $progressTasks->where('completed', true)->count();
    $totalTasks = $progressTasks->count();
    // Rata-rata per bidang tanpa pimpinan (Kadis tidak berada di bidang); garis pembanding = rata-rata seluruh laporan bidang.
    $bidangStats = $departmentStats->reject(fn ($department) => $department['name'] === \App\Services\VisualizationProfile::NO_DEPARTMENT)->values();
    $bidangReports = $bidangStats->sum('report_count');
    $bidangAverage = $bidangReports ? $bidangStats->sum(fn ($department) => $department['average'] * $department['report_count']) / $bidangReports : null;
    $showDepartments = ! $selectedEmployee && ! request('department') && $bidangStats->count() > 0;
    // Tab: opd (ringkasan OPD/bidang), list (daftar pegawai), detail (satu pegawai).
    $mode = $selectedEmployee ? 'detail' : ($view === 'pegawai' ? 'list' : 'opd');
    // Perbandingan dengan periode sebelumnya hanya di tampilan satu pegawai.
    $hasPrevious = $mode === 'detail' && $previousProfile && $previousProfile['report_count'] > 0;
    $tabUrl = fn ($tab) => route('admin.visualizations', array_filter(['unit' => request('unit'), 'period' => $selectedPeriod?->id, 'department' => request('department'), 'view' => $tab === 'pegawai' ? 'pegawai' : null]));
    $personUrl = fn ($id) => route('admin.visualizations', array_filter(['unit' => request('unit'), 'period' => $selectedPeriod?->id, 'view' => 'pegawai', 'employee' => $id]));
    $people = $summaries->filter(fn ($summary) => $summary['evaluator_count'] > 0)->sortByDesc(fn ($summary) => collect($summary['report_scores'])->avg())->values();
    $noDepartment = \App\Services\VisualizationProfile::NO_DEPARTMENT;
@endphp
<div class="visualization-page">
<header class="mb-4">
    <h1 class="h3 fw-bold mb-2">Visualisasi Penilaian</h1>
    <p class="text-muted mb-0">{{ $selectedPeriod?->name ?? 'Belum ada periode penilaian' }} &middot; {{ $selectedPeriod?->workUnit->name ?? '-' }} &middot; {{ $version->title }} v{{ $version->number }}</p>
</header>
<nav class="viz-tabs" aria-label="Jenis visualisasi">
    <a href="{{ $tabUrl('opd') }}" class="viz-tab {{ $mode === 'opd' ? 'is-active' : '' }}" @if ($mode === 'opd') aria-current="page" @endif><i class="bi bi-diagram-3 me-2" aria-hidden="true"></i>OPD &amp; Bidang</a>
    <a href="{{ $tabUrl('pegawai') }}" class="viz-tab {{ $mode !== 'opd' ? 'is-active' : '' }}" @if ($mode !== 'opd') aria-current="page" @endif><i class="bi bi-person me-2" aria-hidden="true"></i>Per Pegawai</a>
</nav>
<div class="visualization-filters">
@include('admin.partials.report-filters')
</div>
<div id="visualization-loading" class="text-muted py-5" role="status" hidden>Memuat visualisasi...</div>
<div class="visualization-body">
    @if ($isOpen)
        <p class="viz-status" data-period-progress>
            <i class="bi bi-hourglass-split" aria-hidden="true"></i>
            Periode masih berjalan, hasil bersifat sementara: {{ $completedTasks }} dari {{ $totalTasks }} laporan masuk ({{ $totalTasks ? number_format($completedTasks / $totalTasks * 100, 0, ',', '.') : 0 }}%).
        </p>
    @endif

    @if ($mode === 'list')
    <section class="viz-card" id="employee-list-section" aria-labelledby="employee-list-heading">
        <div class="viz-card-head">
            <h2 class="h6 fw-bold mb-0" id="employee-list-heading">Daftar Pegawai</h2>
            <span class="small text-muted"><span id="employee-list-count">{{ $people->count() }}</span> pegawai dengan laporan valid</span>
        </div>
        @if ($people->isEmpty())
            <p class="text-muted py-4 mb-0">Belum ada laporan valid untuk filter ini. Nilai kosong tidak dianggap nol.</p>
        @else
        <div class="viz-list-tools">
            <div class="viz-list-search">
                <label for="employee-search" class="form-label small">Cari nama atau bidang</label>
                <input id="employee-search" type="search" class="form-control" placeholder="Ketik nama pegawai" autocomplete="off">
            </div>
            <div>
                <label for="employee-sort" class="form-label small">Urutkan</label>
                <select id="employee-sort" class="form-select">
                    <option value="high" selected>Rata-rata tertinggi</option>
                    <option value="low">Rata-rata terendah</option>
                    <option value="name">Nama (A-Z)</option>
                </select>
            </div>
        </div>
        <ul class="viz-legend list-unstyled" aria-label="Keterangan grafik">
            <li><span class="viz-swatch" aria-hidden="true"></span>Rata-rata pegawai</li>
            <li><span class="viz-tick is-average" aria-hidden="true"></span>Rata-rata seluruh pegawai periode ini ({{ $score($benchmark['average']) }})</li>
        </ul>
        <ol id="employee-list" class="viz-bars list-unstyled mb-0">
            @foreach ($people as $person)
                @php
                    $average = collect($person['report_scores'])->avg();
                    $category = $average === null ? 'unavailable' : ($average < $version->low_boundary ? 'low' : ($average < $version->high_boundary ? 'middle' : 'high'));
                    $departmentName = $person['department_name'] ?: $noDepartment;
                @endphp
                <li class="viz-person-item" data-employee-row="{{ $person['employee']->id }}" data-name="{{ $person['employee']->name }}" data-average="{{ $average }}" data-search="{{ mb_strtolower($person['employee']->name.' '.$departmentName) }}">
                    <a href="{{ $personUrl($person['employee']->id) }}" class="viz-row viz-person" aria-label="{{ $person['employee']->name }}, {{ $departmentName }}, rata-rata {{ $score($average) }}, kategori {{ $categoryLabels[$category] }}. Lihat grafik per aspek.">
                        <span class="viz-label" aria-hidden="true">
                            <span class="viz-person-name">{{ $person['employee']->name }}</span>
                            <small class="d-block text-muted">{{ $departmentName }} &middot; {{ $person['evaluator_count'] }} laporan</small>
                        </span>
                        <span class="viz-track" aria-hidden="true">
                            <span class="viz-bar" style="width: {{ $position($average) }}%"></span>
                            @if ($benchmark['average'] !== null)<span class="viz-mark is-average" style="left: {{ $position($benchmark['average']) }}%"></span>@endif
                        </span>
                        <span class="viz-value" aria-hidden="true">{{ $score($average) }}</span>
                        <span class="viz-delta" aria-hidden="true"><span class="visualization-category category-{{ $category }}">{{ $categoryLabels[$category] }}</span></span>
                        <i class="bi bi-chevron-right viz-person-chevron" aria-hidden="true"></i>
                    </a>
                </li>
            @endforeach
        </ol>
        <p id="employee-list-empty" class="text-muted py-3 mb-0" hidden>Tidak ada pegawai yang cocok dengan pencarian.</p>
        @endif
        <p class="small text-muted mt-3 mb-0">Pilih nama untuk melihat grafik per aspek pegawai tersebut.</p>
    </section>
    @else

    @if ($mode === 'detail')
    <div class="viz-person-head">
        <a href="{{ $tabUrl('pegawai') }}" class="small fw-semibold text-decoration-none"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Kembali ke daftar pegawai</a>
        <h2 class="h5 fw-bold mt-2 mb-0">{{ $profileLabel }}</h2>
        <p class="small text-muted mb-0">{{ $summaries->first()['department_name'] ?? null ?: $noDepartment }} &middot; {{ $selectedPeriod?->name }}</p>
    </div>
    @endif

    <section class="viz-kpis" aria-label="Angka utama {{ $profileLabel }}">
        <div class="viz-kpi">
            <span>Rata-rata Skor</span>
            <strong>{{ $score($profile['average']) }}</strong>
            <small>@unless ($selectedEmployee){{ $categoryLabels[$profile['category']] }} &middot; @endunless skala {{ $version->scale_min }}-{{ $version->scale_max }} @if ($hasPrevious && ($change = $delta($profile['average'], $previousProfile['average']))) &middot; {{ $change['label'] }} dari periode lalu @endif</small>
        </div>
        @if ($selectedEmployee)
            <div class="viz-kpi"><span>Kategori</span><strong>{{ $categoryLabels[$profile['category']] }}</strong><small>menurut batas instrumen</small></div>
        @else
            <div class="viz-kpi"><span>Pegawai Dinilai</span><strong>{{ $assessedCount }}</strong><small>{{ $profileLabel }}</small></div>
        @endif
        <div class="viz-kpi"><span>Laporan Valid</span><strong>{{ $profile['report_count'] }}</strong><small>{{ $profile['excluded_count'] }} dikecualikan</small></div>
        <div class="viz-kpi"><span>Pendapat Naik Jabatan</span><strong>{{ $profile['recommendation_percentage'] === null ? '-' : number_format($profile['recommendation_percentage'], 0, ',', '.').'%' }}</strong><small>{{ $profile['recommendation_yes'] }} dari {{ $profile['report_count'] }} penilai menyarankan</small></div>
    </section>

    @if ($profile['report_count'] === 0)
        <section class="viz-card viz-empty">
            <h2 class="h6 fw-bold">Belum ada laporan valid untuk filter ini.</h2>
            <p class="text-muted mb-0">Pilih periode, bidang, atau pegawai lain. Nilai kosong tidak dianggap nol.</p>
        </section>
    @else
    <div class="viz-grid">
        <section class="viz-card {{ $mode === 'opd' ? '' : 'viz-card-wide' }}" id="aspect-chart" aria-labelledby="aspect-chart-heading">
            <div class="viz-card-head">
                <h2 class="h6 fw-bold mb-0" id="aspect-chart-heading">Rata-rata per Aspek</h2>
                <span class="small text-muted">{{ $profileLabel }}</span>
            </div>
            @if ($hasPrevious || $compare)
            <ul class="viz-legend list-unstyled" aria-label="Keterangan grafik">
                <li><span class="viz-swatch" aria-hidden="true"></span>{{ $selectedPeriod?->name }}</li>
                @if ($hasPrevious)<li><span class="viz-tick is-previous" aria-hidden="true"></span>{{ $previousPeriod->name }}</li>@endif
                @if ($compare)<li><span class="viz-tick is-average" aria-hidden="true"></span>Rata-rata seluruh pegawai periode ini</li>@endif
            </ul>
            @endif
            <ol class="viz-bars list-unstyled mb-0 {{ $hasPrevious ? '' : 'no-delta' }}">
                @foreach ($aspectRows as $aspect)
                    @php
                        $previous = $previousById->get($aspect['id'])['average_score'] ?? null;
                        $change = $hasPrevious ? $delta($aspect['average_score'], $previous) : null;
                        $description = $aspect['name'].': '.$score($aspect['average_score']).($hasPrevious ? ', periode lalu '.$score($previous) : '').($compare ? ', rata-rata seluruh pegawai '.$score($aspect['benchmark']) : '');
                    @endphp
                    <li class="viz-row" data-aspect-row="{{ $aspect['id'] }}" title="{{ $description }}">
                        <span class="viz-label">{{ $aspect['name'] }}</span>
                        <span class="viz-track" role="img" aria-label="{{ $description }}">
                            <span class="viz-bar" style="width: {{ $position($aspect['average_score']) }}%"></span>
                            @if ($hasPrevious && $previous !== null)<span class="viz-mark is-previous" style="left: {{ $position($previous) }}%"></span>@endif
                            @if ($compare && $aspect['benchmark'] !== null)<span class="viz-mark is-average" style="left: {{ $position($aspect['benchmark']) }}%"></span>@endif
                        </span>
                        <span class="viz-value">{{ $score($aspect['average_score']) }}</span>
                        @if ($hasPrevious)
                        <span class="viz-delta" data-aspect-delta>@if ($change)<span class="visually-hidden">{{ $change['text'] }} </span>{{ $change['label'] }} @endif</span>
                        @endif
                    </li>
                @endforeach
            </ol>
            @if ($mode === 'detail' && ! $hasPrevious)
                <p class="small text-muted mt-3 mb-0">Belum ada periode sebelumnya dengan instrumen yang sama sebagai pembanding.</p>
            @endif
        </section>

        @if ($mode === 'opd')
        @php
            // Donat komposisi kategori pegawai (batas instrumen): 3 bagian dari satu keseluruhan, dengan celah 2px antarbagian.
            $bandTotals = collect(['low', 'middle', 'high'])->mapWithKeys(fn ($band) => [$band => $departmentStats->sum(fn ($department) => $department['bands'][$band])]);
            $donutTotal = $bandTotals->sum();
            $radius = 54;
            $circumference = 2 * M_PI * $radius;
            $gap = $bandTotals->filter()->count() > 1 ? 2 : 0;
            $offset = 0;
            $bandRanges = ['low' => '< '.$version->low_boundary, 'middle' => $version->low_boundary.' sampai < '.$version->high_boundary, 'high' => '≥ '.$version->high_boundary];
        @endphp
        @if ($donutTotal > 0)
        <section class="viz-card" id="category-donut" aria-labelledby="category-donut-heading">
            <div class="viz-card-head">
                <h2 class="h6 fw-bold mb-0" id="category-donut-heading">Komposisi Kategori Pegawai</h2>
                <span class="small text-muted">{{ $profileLabel }}</span>
            </div>
            <div class="viz-donut-layout">
                <svg class="viz-donut" viewBox="0 0 140 140" role="img" aria-label="{{ $bandTotals->map(fn ($n, $band) => $categoryLabels[$band].' '.$n.' pegawai')->implode(', ') }} dari {{ $donutTotal }} pegawai">
                    <circle cx="70" cy="70" r="{{ $radius }}" fill="none" stroke="#eef1f6" stroke-width="22"></circle>
                    @foreach ($bandTotals as $band => $count)
                        @if ($count > 0)
                            @php
                                $length = $count / $donutTotal * $circumference;
                            @endphp
                            <circle class="viz-donut-segment band-stroke-{{ $band }}" cx="70" cy="70" r="{{ $radius }}" fill="none" stroke-width="22"
                                stroke-dasharray="{{ round(max(0, $length - $gap), 3) }} {{ round($circumference, 3) }}" stroke-dashoffset="{{ round(-$offset, 3) }}" transform="rotate(-90 70 70)">
                                <title>{{ $categoryLabels[$band] }}: {{ $count }} pegawai ({{ number_format($count / $donutTotal * 100, 0, ',', '.') }}%)</title>
                            </circle>
                            @php
                                $offset += $length;
                            @endphp
                        @endif
                    @endforeach
                    <text x="70" y="68" text-anchor="middle" class="viz-donut-total">{{ $donutTotal }}</text>
                    <text x="70" y="86" text-anchor="middle" class="viz-donut-caption">pegawai</text>
                </svg>
                <ul class="viz-donut-legend list-unstyled mb-0">
                    @foreach ($bandTotals as $band => $count)
                        <li>
                            <span class="viz-swatch band-{{ $band }}" aria-hidden="true"></span>
                            <span class="viz-donut-name">{{ $categoryLabels[$band] }} <small class="text-muted">{{ $bandRanges[$band] }}</small></span>
                            <strong>{{ $count }}</strong>
                            <span class="text-muted">{{ number_format($count / $donutTotal * 100, 0, ',', '.') }}%</span>
                        </li>
                    @endforeach
                </ul>
            </div>
            <p class="small text-muted mt-3 mb-0">Kategori tiap pegawai dari rata-rata seluruh laporan validnya, menurut batas instrumen.</p>
        </section>
        @endif
        @endif

        @if ($showDepartments)
        <section class="viz-card viz-card-wide" id="department-chart" aria-labelledby="department-chart-heading">
            <div class="viz-card-head">
                <h2 class="h6 fw-bold mb-0" id="department-chart-heading">Rata-rata per Bidang</h2>
                <span class="small text-muted">{{ $bidangStats->count() }} bidang</span>
            </div>
            <ul class="viz-legend list-unstyled" aria-label="Keterangan grafik">
                <li><span class="viz-swatch" aria-hidden="true"></span>Rata-rata bidang</li>
                <li><span class="viz-tick is-average" aria-hidden="true"></span>Rata-rata seluruh bidang ({{ $score($bidangAverage) }})</li>
            </ul>
            <ol class="viz-bars list-unstyled mb-0">
                @foreach ($bidangStats as $department)
                    @php
                        $description = $department['name'].': '.$score($department['average']).' dari '.$department['employee_count'].' pegawai';
                    @endphp
                    <li class="viz-row viz-row-compact" data-department-row title="{{ $description }}">
                        <span class="viz-label">{{ $department['name'] }}</span>
                        <span class="viz-track" role="img" aria-label="{{ $description }}">
                            <span class="viz-bar" style="width: {{ $position($department['average']) }}%"></span>
                            <span class="viz-mark is-average" style="left: {{ $position($bidangAverage) }}%"></span>
                        </span>
                        <span class="viz-value">{{ $score($department['average']) }}</span>
                    </li>
                @endforeach
            </ol>
        </section>
        @endif

    </div>


    @if ($mode === 'detail')
    <details class="viz-card viz-table">
        <summary class="fw-semibold">Tabel Rincian Skor per Aspek</summary>
        <div class="table-responsive mt-3">
            <table class="table align-middle visualization-aspect-table mb-0">
                <thead><tr><th>Aspek</th><th>Jawaban Valid</th><th>Skor</th>@if ($hasPrevious)<th>{{ $previousPeriod->name }}</th><th>Perubahan</th>@endif @if ($compare)<th>Rata-rata Seluruh Pegawai</th>@endif<th>Kategori</th></tr></thead>
                <tbody>
                @foreach ($profile['aspects'] as $aspect)
                    @php
                        $previous = $previousById->get($aspect['id'])['average_score'] ?? null;
                    @endphp
                    <tr>
                        <th scope="row" class="fw-semibold">{{ $aspect['name'] }}</th>
                        <td>{{ $aspect['count'] }}</td>
                        <td>{{ $score($aspect['average_score']) }}</td>
                        @if ($hasPrevious)<td>{{ $score($previous) }}</td><td class="text-nowrap">{{ $delta($aspect['average_score'], $previous)['label'] ?? '-' }}</td>@endif
                        @if ($compare)<td>{{ $score($aspect['benchmark']) }}</td>@endif
                        <td><span class="visualization-category category-{{ $aspect['category'] }}">{{ $categoryLabels[$aspect['category']] }}</span></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </details>
    @endif
    @endif
    @endif

    <p class="small text-muted mt-4">
        Rata-rata dihitung dari laporan valid dengan bobot sama. Kategori mengikuti batas {{ $version->title }} v{{ $version->number }}: rendah &lt; {{ $version->low_boundary }}, menengah {{ $version->low_boundary }} sampai &lt; {{ $version->high_boundary }}, tinggi &ge; {{ $version->high_boundary }}. Rumus dan batas menunggu ketentuan instansi. Identitas penilai tidak ditampilkan.
        <a href="{{ route('admin.summary', ['unit' => $selectedPeriod?->work_unit_id, 'period' => $selectedPeriod?->id, 'department' => request('department'), 'employee' => $selectedEmployee ?: null]) }}">Buka Laporan Penilaian dengan filter ini</a>.
    </p>
</div>
</div>
@endsection
@push('scripts')
@vite('resources/js/admin-dashboard.js')
@endpush
