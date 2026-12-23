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
    $hasPrevious = $previousProfile && $previousProfile['report_count'] > 0;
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
    $showDepartments = ! $selectedEmployee && ! request('department') && $departmentStats->count() > 0;
    $showCategories = ! $selectedEmployee && $departmentStats->count() > 0;
@endphp
<div class="visualization-page">
<header class="mb-4">
    <h1 class="h3 fw-bold mb-2">Visualisasi Penilaian</h1>
    <p class="text-muted mb-0">{{ $selectedPeriod?->name ?? 'Belum ada periode penilaian' }} &middot; {{ $selectedPeriod?->workUnit->name ?? '-' }} &middot; {{ $version->title }} v{{ $version->number }}</p>
</header>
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

    <section class="viz-kpis" aria-label="Angka utama {{ $profileLabel }}">
        <div class="viz-kpi">
            <span>Rata-rata Skor</span>
            <strong>{{ $score($profile['average']) }}</strong>
            <small>{{ $categoryLabels[$profile['category']] }} &middot; skala {{ $version->scale_min }}-{{ $version->scale_max }} @if ($hasPrevious && ($change = $delta($profile['average'], $previousProfile['average']))) &middot; {{ $change['label'] }} dari periode lalu @endif</small>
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
        <section class="viz-card viz-card-wide" id="aspect-chart" aria-labelledby="aspect-chart-heading">
            <div class="viz-card-head">
                <h2 class="h6 fw-bold mb-0" id="aspect-chart-heading">Rata-rata per Aspek</h2>
                <span class="small text-muted">{{ $profileLabel }}</span>
            </div>
            <ul class="viz-legend list-unstyled" aria-label="Keterangan grafik">
                <li><span class="viz-swatch" aria-hidden="true"></span>{{ $selectedPeriod?->name }}</li>
                @if ($hasPrevious)<li><span class="viz-tick is-previous" aria-hidden="true"></span>{{ $previousPeriod->name }}</li>@endif
                @if ($compare)<li><span class="viz-tick is-average" aria-hidden="true"></span>Rata-rata seluruh pegawai periode ini</li>@endif
            </ul>
            <ol class="viz-bars list-unstyled mb-0">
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
                        <span class="viz-delta" data-aspect-delta>@if ($change)<span class="visually-hidden">{{ $change['text'] }} </span>{{ $change['label'] }} @endif</span>
                    </li>
                @endforeach
            </ol>
            @unless ($hasPrevious)
                <p class="small text-muted mt-3 mb-0">Belum ada periode sebelumnya dengan instrumen yang sama sebagai pembanding.</p>
            @endunless
        </section>

        @if ($showDepartments)
        <section class="viz-card" id="department-chart" aria-labelledby="department-chart-heading">
            <div class="viz-card-head">
                <h2 class="h6 fw-bold mb-0" id="department-chart-heading">Rata-rata per Bidang</h2>
                <span class="small text-muted">{{ $departmentStats->count() }} bidang</span>
            </div>
            <ul class="viz-legend list-unstyled" aria-label="Keterangan grafik">
                <li><span class="viz-swatch" aria-hidden="true"></span>Rata-rata bidang</li>
                <li><span class="viz-tick is-average" aria-hidden="true"></span>Rata-rata OPD ({{ $score($profile['average']) }})</li>
            </ul>
            <ol class="viz-bars list-unstyled mb-0">
                @foreach ($departmentStats as $department)
                    @php
                        $description = $department['name'].': '.$score($department['average']).' dari '.$department['employee_count'].' pegawai';
                    @endphp
                    <li class="viz-row viz-row-compact" data-department-row title="{{ $description }}">
                        <span class="viz-label">{{ $department['name'] }}</span>
                        <span class="viz-track" role="img" aria-label="{{ $description }}">
                            <span class="viz-bar" style="width: {{ $position($department['average']) }}%"></span>
                            <span class="viz-mark is-average" style="left: {{ $position($profile['average']) }}%"></span>
                        </span>
                        <span class="viz-value">{{ $score($department['average']) }}</span>
                    </li>
                @endforeach
            </ol>
        </section>
        @endif

        @if ($showCategories)
        @php
            $categoryRows = $departmentStats->count() > 1
                ? collect([['name' => 'Seluruh OPD', 'employee_count' => $departmentStats->sum('employee_count'), 'bands' => collect(['low', 'middle', 'high'])->mapWithKeys(fn ($band) => [$band => $departmentStats->sum(fn ($d) => $d['bands'][$band])])->all(), 'total' => true]])->concat($departmentStats)
                : $departmentStats;
        @endphp
        <section class="viz-card" id="category-chart" aria-labelledby="category-chart-heading">
            <div class="viz-card-head">
                <h2 class="h6 fw-bold mb-0" id="category-chart-heading">Kategori Pegawai per Bidang</h2>
                <span class="small text-muted">jumlah pegawai</span>
            </div>
            <ul class="viz-legend list-unstyled" aria-label="Keterangan warna">
                <li><span class="viz-swatch band-low" aria-hidden="true"></span>Rendah &lt; {{ $version->low_boundary }}</li>
                <li><span class="viz-swatch band-middle" aria-hidden="true"></span>Menengah {{ $version->low_boundary }} sampai &lt; {{ $version->high_boundary }}</li>
                <li><span class="viz-swatch band-high" aria-hidden="true"></span>Tinggi &ge; {{ $version->high_boundary }}</li>
            </ul>
            <ol class="viz-bars list-unstyled mb-0">
                @foreach ($categoryRows as $row)
                    @php
                        $description = $row['name'].': '.collect(['low', 'middle', 'high'])->map(fn ($band) => $categoryLabels[$band].' '.$row['bands'][$band])->implode(', ').' dari '.$row['employee_count'].' pegawai';
                    @endphp
                    <li class="viz-row viz-row-stack {{ ! empty($row['total']) ? 'is-total' : '' }}" data-category-row title="{{ $description }}">
                        <span class="viz-label">{{ $row['name'] }}</span>
                        <span class="viz-stack" role="img" aria-label="{{ $description }}">
                            @foreach (['low', 'middle', 'high'] as $band)
                                @if ($row['bands'][$band] > 0)
                                    <span class="viz-segment band-{{ $band }}" style="flex-grow: {{ $row['bands'][$band] }}">{{ $row['bands'][$band] }}</span>
                                @endif
                            @endforeach
                        </span>
                    </li>
                @endforeach
            </ol>
        </section>
        @endif
    </div>

    @unless ($selectedEmployee)
    <section class="viz-card" aria-labelledby="ranking-heading" id="employee-ranking-section">
        <div class="viz-card-head">
            <h2 class="h6 fw-bold mb-0" id="ranking-heading">Peringkat Rata-rata Pegawai</h2>
            <span class="small text-muted">terendah di atas</span>
        </div>
        <ul class="viz-legend list-unstyled" aria-label="Keterangan grafik">
            <li><span class="viz-swatch" aria-hidden="true"></span>Rata-rata pegawai</li>
            <li><span class="viz-tick is-previous" aria-hidden="true"></span>Rata-rata periode ({{ $score($benchmark['average']) }})</li>
        </ul>
        <ol id="employee-ranking" class="employee-ranking list-unstyled mb-0"></ol>
        <button id="employee-ranking-more" type="button" class="btn btn-outline-secondary btn-sm mt-3" hidden></button>
        <p id="chart-empty" class="text-muted py-4 mb-0" hidden>Belum ada laporan valid.</p>
        <p class="small text-muted mt-3 mb-0">Pilih nama untuk membuka Laporan Penilaian pegawai tersebut.</p>
    </section>
    @endunless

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

    <p class="small text-muted mt-4">
        Rata-rata dihitung dari laporan valid dengan bobot sama. Kategori mengikuti batas {{ $version->title }} v{{ $version->number }}: rendah &lt; {{ $version->low_boundary }}, menengah {{ $version->low_boundary }} sampai &lt; {{ $version->high_boundary }}, tinggi &ge; {{ $version->high_boundary }}. Rumus dan batas menunggu ketentuan instansi. Identitas penilai tidak ditampilkan.
        <a href="{{ route('admin.summary', ['unit' => $selectedPeriod?->work_unit_id, 'period' => $selectedPeriod?->id, 'department' => request('department'), 'employee' => $selectedEmployee ?: null]) }}">Buka Laporan Penilaian dengan filter ini</a>.
    </p>
</div>
</div>
@endsection
@push('scripts')
<script id="visualization-data" type="application/json" data-summary-url="{{ route('admin.summary',['unit'=>$selectedPeriod?->work_unit_id,'period'=>$selectedPeriod?->id,'department'=>request('department')]) }}">{!! Illuminate\Support\Js::encode(['employees'=>$chartEmployees,'periodAverage'=>$benchmark['average'],'scale'=>['min'=>$version->scale_min,'max'=>$version->scale_max,'low'=>$version->low_boundary,'high'=>$version->high_boundary]]) !!}</script>
@vite('resources/js/admin-dashboard.js')
@endpush
