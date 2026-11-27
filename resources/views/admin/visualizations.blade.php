@extends('layouts.app')
@section('page-title','Visualisasi Penilaian')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/visualizations.css') }}?v={{ filemtime(public_path('css/visualizations.css')) }}">
@endpush
@section('content')
@php
    $profile = $visualization['profile'];
    $benchmark = $visualization['benchmark'];
    $profileLabel = $selectedEmployee ? ($employees->firstWhere('id', $selectedEmployee)?->name ?? 'Pegawai terpilih') : (request('department') ? 'Pegawai Bidang Terpilih' : 'Seluruh Pegawai');
    $categoryLabels = ['low'=>'Rendah', 'middle'=>'Menengah', 'high'=>'Tinggi', 'unavailable'=>'Belum tersedia'];
    $displayScore = fn($value) => $value === null ? '-' : number_format($value, 2, ',', '.');
    $benchmarkAspects = $benchmark['aspects']->keyBy('id');
@endphp
<div class="visualization-page">
<header class="mb-4"><h1 class="h3 fw-bold mb-2">Analisis Perilaku Pegawai</h1><p class="text-muted mb-0">{{ $selectedPeriod?->name ?? 'Belum ada periode penilaian' }} &middot; {{ $version->title }} v{{ $version->number }}</p></header>
<div class="visualization-filters">
@include('admin.partials.report-filters')
</div>
<div id="visualization-loading" class="text-muted py-5" role="status" hidden>Memuat visualisasi...</div>
<div class="visualization-body">
<section class="visualization-profile" aria-label="Ringkasan profil penilaian">
    <div class="visualization-person"><span class="visualization-avatar" aria-hidden="true">{{ $selectedEmployee ? mb_substr($profileLabel, 0, 1) : 'OPD' }}</span><div><span class="small text-primary fw-semibold">{{ $selectedEmployee ? 'PROFIL PEGAWAI' : 'RINGKASAN PERIODE' }}</span><h2 class="h5 fw-bold mt-1 mb-1">{{ $profileLabel }}</h2><small class="text-muted">{{ $selectedPeriod?->workUnit->name ?? '-' }} &middot; {{ $selectedPeriod?->name ?? '-' }}</small></div></div>
    <div class="visualization-metric"><span>Skor Keseluruhan</span><strong>{{ $displayScore($profile['average']) }}</strong><small>Skala {{ $version->scale_min }}-{{ $version->scale_max }}</small></div>
    <div class="visualization-metric"><span>Laporan Penilaian</span><strong>{{ $profile['report_count'] }}</strong><small>Laporan valid &middot; {{ $profile['excluded_count'] }} dikecualikan</small></div>
    <div class="visualization-metric"><span>Pendapat Naik Jabatan</span><strong>{{ $profile['recommendation_percentage'] === null ? '-' : number_format($profile['recommendation_percentage'], 0, ',', '.').'%' }}</strong><small>{{ $profile['recommendation_yes'] }} penilai menyarankan</small></div>
</section>
<div class="visualization-analysis">
    <section class="visualization-radar" aria-labelledby="radar-heading"><div class="d-flex justify-content-between gap-3"><div><h2 class="h5 fw-bold mb-1" id="radar-heading">Spider Chart Kompetensi Perilaku</h2><p class="small text-muted mb-0">Skala {{ $version->scale_min }}-{{ $version->scale_max }} &middot; Pembanding: seluruh laporan valid pada periode yang sama.</p></div><span class="badge text-bg-secondary align-self-start">v{{ $version->number }}</span></div>
        @if($profile['report_count'] > 0)
        <div class="visualization-radar-canvas"><canvas id="employee-radar-chart" role="img" aria-label="Profil aspek {{ $profileLabel }} dibandingkan rata-rata periode. Angka lengkap tersedia pada tabel rincian skor."></canvas></div>
        @if($aspects->count() < 3)<p class="small text-muted">Kurang dari tiga aspek: perbandingan ditampilkan sebagai grafik batang.</p>@endif
        @else<div class="visualization-chart-empty"><h3 class="h6 fw-bold">Belum ada laporan valid untuk profil ini.</h3><p class="text-muted">Pilih pegawai atau periode lain. Nilai kosong tidak dianggap nol.</p></div>@endif
    </section>
    <aside class="visualization-insights" aria-labelledby="insight-heading"><h2 class="h5 fw-bold mb-1" id="insight-heading">Insight Utama</h2><p class="small text-muted mb-4">{{ $profile['report_count'] }} laporan valid dalam filter aktif.</p>
        @if($profile['report_count'] > 0)
        <div class="visualization-strength"><span class="small fw-semibold">{{ $visualization['balanced'] ? 'SELURUH ASPEK SEIMBANG' : 'SKOR RELATIF TERTINGGI' }}</span><strong>{{ $visualization['balanced'] ? 'Tidak ada aspek yang lebih menonjol' : implode(', ', $visualization['highest']) }}</strong><small>{{ $visualization['balanced'] ? 'Semua aspek memiliki rata-rata yang sama.' : 'Berdasarkan rata-rata jawaban valid per aspek.' }}</small></div>
        <div class="visualization-development"><span class="small fw-semibold">PRIORITAS PEMBAHASAN</span><strong>{{ $visualization['balanced'] ? 'Bahas seluruh aspek sesuai konteks kerja' : implode(', ', $visualization['lowest']) }}</strong><small>Prioritas relatif, bukan keputusan kepegawaian otomatis.</small></div>
        @else<p class="text-muted">Insight tersedia setelah ada penilaian lengkap dalam rentang skor instrumen.</p>@endif
        <dl class="visualization-insight-facts"><div><dt>Instrumen</dt><dd>{{ $version->title }}</dd></div><div><dt>Kategori sementara</dt><dd>{{ $categoryLabels[$profile['category']] }}</dd></div></dl>
        <p class="small text-muted">Rendah &lt; {{ $version->low_boundary }}, menengah {{ $version->low_boundary }} sampai &lt; {{ $version->high_boundary }}, tinggi &ge; {{ $version->high_boundary }}. Rumus dan ambang menunggu pengesahan instansi.</p>
        <a class="visualization-recap-link" href="{{ route('admin.summary', ['unit'=>$selectedPeriod?->work_unit_id, 'period'=>$selectedPeriod?->id, 'department'=>request('department'), 'employee'=>$selectedEmployee ?: null, 'threshold'=>$threshold]) }}">Buka rekap dengan konteks ini<i class="bi bi-arrow-right ms-2" aria-hidden="true"></i></a>
    </aside>
</div>
<section class="visualization-aspects" aria-labelledby="aspect-table-heading"><div class="visualization-section-heading"><h2 class="h5 fw-bold mb-1" id="aspect-table-heading">Rincian Skor per Aspek</h2><p class="small text-muted mb-0">Rata-rata periode mencakup seluruh bidang dan termasuk pegawai terpilih, dalam versi yang sama. Bobot tiap jawaban valid sama.</p></div>
    <div class="table-responsive"><table class="table align-middle visualization-aspect-table"><thead><tr><th>Aspek</th><th>Jawaban Valid</th><th>Skor Profil</th><th>Rata-rata Periode</th><th>Kategori</th></tr></thead><tbody>
    @forelse($profile['aspects'] as $aspect)<tr><th scope="row" class="fw-semibold">{{ $aspect['name'] }}</th><td>{{ $aspect['count'] }}</td><td>{{ $displayScore($aspect['average_score']) }}</td><td>{{ $displayScore($benchmarkAspects->get($aspect['id'])['average_score'] ?? null) }}</td><td><span class="visualization-category category-{{ $aspect['category'] }}">{{ $categoryLabels[$aspect['category']] }}</span></td></tr>@empty<tr><td colspan="5" class="text-muted py-4">Belum ada pertanyaan dalam instrumen.</td></tr>@endforelse
    </tbody></table></div>
</section>
<div class="visualization-secondary">
@include('admin.partials.statistics')
<section class="border-bottom pb-4 mb-4"><h3 class="h5 fw-bold">Sebaran Jawaban per Pertanyaan</h3><p class="small text-muted"><span id="question-report-count">0</span> laporan valid. Luas bubble menunjukkan jumlah jawaban.</p>
<div class="d-flex flex-wrap gap-3 small mb-3"><span><span class="scale-dot" style="background:#b92e3c"></span>Rendah &lt; {{ $version->low_boundary }}</span><span><span class="scale-dot" style="background:#d7a21c"></span>Menengah &lt; {{ $version->high_boundary }}</span><span><span class="scale-dot" style="background:#198754"></span>Tinggi &ge; {{ $version->high_boundary }}</span></div>
<div class="overflow-auto" id="question-chart-scroll" tabindex="0" role="region" aria-label="Sebaran per pertanyaan"><div class="question-chart-container"><canvas id="question-bubble-chart" role="img" aria-label="Distribusi nilai per pertanyaan"></canvas></div></div><p id="question-empty" class="text-muted py-4" hidden>Belum ada laporan valid.</p>
<details class="mt-3"><summary class="fw-semibold">Tabel Distribusi Jawaban</summary><div class="table-responsive mt-3"><table class="table table-sm" style="min-width:780px"><thead><tr><th>Pertanyaan</th>@for($i=$version->scale_min;$i<=$version->scale_max;$i++)<th class="text-center">{{ $i }}</th>@endfor<th>Total</th><th>Rata-rata</th><th>Rendah</th></tr></thead><tbody id="question-distribution-rows"></tbody></table></div></details>
</section>
<section><div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3"><div><h3 class="h5 fw-bold">Sebaran Penilaian Pegawai</h3><p class="small text-muted mb-0">Luas bubble: jumlah laporan dengan rata-rata di bawah <span id="current-threshold">{{ $threshold }}</span>.</p></div><div><label for="low-score-threshold" class="form-label small">Batas Eksplorasi</label><input id="low-score-threshold" class="form-control" type="number" value="{{ $threshold }}" min="{{ $version->scale_min }}" max="{{ $version->scale_max }}" step="0.01" style="width:110px"></div></div>
<div class="row g-4"><div class="col-lg-8"><div class="bubble-chart-container"><canvas id="employee-bubble-chart" role="img" aria-label="Sebaran rata-rata pegawai dan jumlah penilai"></canvas></div><p id="chart-empty" class="text-muted py-4" hidden>Belum ada laporan valid.</p></div><div class="col-lg-4"><h4 class="h6 fw-bold">Laporan Rendah Terbanyak</h4><ul id="low-score-ranking" class="list-unstyled"></ul><p id="ranking-empty" class="small text-muted" hidden>Tidak ada laporan di bawah batas.</p></div></div></section>
<p class="small text-muted mt-4">Kategori dan rumus masih menunggu ketentuan instansi.</p>
</div>
</div>
</div>
@endsection
@push('scripts')
<script id="visualization-data" type="application/json" data-summary-url="{{ route('admin.summary',['unit'=>$selectedPeriod?->work_unit_id,'period'=>$selectedPeriod?->id,'department'=>request('department')]) }}">{!! Illuminate\Support\Js::encode(['employees'=>$chartEmployees,'aspects'=>$aspects->map->only(['id','name']),'selectedEmployee'=>$selectedEmployee,'radarProfile'=>[...$profile,'label'=>$profileLabel],'radarBenchmark'=>$benchmark,'scale'=>['min'=>$version->scale_min,'max'=>$version->scale_max,'low'=>$version->low_boundary,'high'=>$version->high_boundary]]) !!}</script>
@vite('resources/js/admin-dashboard.js')
@endpush
