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
    $compare = $visualization['compare'];
    $formatDelta = fn($value) => $value === null ? '-' : ($value < 0 ? '−' : '+').number_format(abs($value), 2, ',', '.');
    $aspectFact = fn($aspect) => $aspect['name'].' '.$displayScore($aspect['average_score']).($compare ? ' ('.$formatDelta($aspect['delta']).' dari rata-rata periode)' : '');
    // Mode pembanding: aspek dengan selisih terendah di atas, sejalan dengan "Prioritas Pembahasan".
    $tableAspects = $compare ? $profile['aspects']->sortBy(fn($aspect) => $aspect['delta'] ?? INF)->values() : $profile['aspects'];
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
    @if($selectedEmployee)
    <section class="visualization-radar" aria-labelledby="radar-heading"><div class="d-flex justify-content-between gap-3"><div><h2 class="h5 fw-bold mb-1" id="radar-heading">Spider Chart Kompetensi Perilaku</h2><p class="small text-muted mb-0">Skala {{ $version->scale_min }}-{{ $version->scale_max }} &middot; Pembanding: seluruh laporan valid pada periode yang sama.</p></div><span class="badge text-bg-secondary align-self-start">v{{ $version->number }}</span></div>
        @if($profile['report_count'] > 0)
        <div class="visualization-radar-canvas"><canvas id="employee-radar-chart" role="img" aria-label="Profil aspek {{ $profileLabel }} dibandingkan rata-rata periode. Angka lengkap tersedia pada tabel rincian skor."></canvas></div>
        @if($aspects->count() < 3)<p class="small text-muted">Kurang dari tiga aspek: perbandingan ditampilkan sebagai grafik batang.</p>@else<p class="small text-muted d-sm-none mb-0">Layar sempit: perbandingan ditampilkan sebagai grafik batang.</p>@endif
        @else<div class="visualization-chart-empty"><h3 class="h6 fw-bold">Belum ada laporan valid untuk profil ini.</h3><p class="text-muted">Pilih pegawai atau periode lain. Nilai kosong tidak dianggap nol.</p></div>@endif
    </section>
    @else
    @include('admin.partials.aspect-bands', ['bandsClass' => 'visualization-radar'])
    @endif
    <aside class="visualization-insights" aria-labelledby="insight-heading"><h2 class="h5 fw-bold mb-1" id="insight-heading">Insight Utama</h2><p class="small text-muted mb-4">{{ $profile['report_count'] }} laporan valid dalam filter aktif.</p>
        @if($profile['report_count'] > 0)
        @php
            $strengthLabel = $visualization['balanced'] ? 'SELURUH ASPEK SEIMBANG' : ($visualization['small_difference'] ? 'PERBEDAAN ANTARASPEK KECIL' : ($compare ? 'PALING DI ATAS RATA-RATA PERIODE' : 'SKOR RELATIF TERTINGGI'));
            $spreadNote = $visualization['small_difference'] && ! $visualization['balanced'] ? ' Selisih tertinggi dan terendah hanya '.$displayScore($visualization['spread']).' poin, jadi anggap setara.' : '';
        @endphp
        <div class="visualization-strength" data-insight="strength"><span class="small fw-semibold">{{ $strengthLabel }}</span><strong>{{ $visualization['balanced'] ? 'Tidak ada aspek yang lebih menonjol' : implode(', ', $visualization['highest']) }}</strong><small>{{ $visualization['balanced'] ? 'Semua aspek memiliki rata-rata yang sama.' : collect($visualization['highest_detail'])->map($aspectFact)->implode('; ').'.'.$spreadNote }}</small></div>
        <div class="visualization-development" data-insight="development"><span class="small fw-semibold">PRIORITAS PEMBAHASAN</span><strong>{{ $visualization['balanced'] ? 'Bahas seluruh aspek sesuai konteks kerja' : implode(', ', $visualization['lowest']) }}</strong><small>@unless($visualization['balanced']){{ collect($visualization['lowest_detail'])->map($aspectFact)->implode('; ') }}. @endunless Prioritas relatif, bukan keputusan kepegawaian otomatis.</small></div>
        @else<p class="text-muted">Insight tersedia setelah ada penilaian lengkap dalam rentang skor instrumen.</p>@endif
        <dl class="visualization-insight-facts"><div><dt>Instrumen</dt><dd>{{ $version->title }}</dd></div><div><dt>Kategori sementara</dt><dd>{{ $categoryLabels[$profile['category']] }}</dd></div></dl>
        <p class="small text-muted">Rendah &lt; {{ $version->low_boundary }}, menengah {{ $version->low_boundary }} sampai &lt; {{ $version->high_boundary }}, tinggi &ge; {{ $version->high_boundary }}. Rumus dan ambang menunggu pengesahan instansi.</p>
        <a class="visualization-recap-link" href="{{ route('admin.summary', ['unit'=>$selectedPeriod?->work_unit_id, 'period'=>$selectedPeriod?->id, 'department'=>request('department'), 'employee'=>$selectedEmployee ?: null, 'threshold'=>$threshold]) }}">Buka rekap dengan konteks ini<i class="bi bi-arrow-right ms-2" aria-hidden="true"></i></a>
    </aside>
</div>
<section class="visualization-aspects" aria-labelledby="aspect-table-heading"><div class="visualization-section-heading"><h2 class="h5 fw-bold mb-1" id="aspect-table-heading">Rincian Skor per Aspek</h2><p class="small text-muted mb-0">@if($compare)Rata-rata periode mencakup seluruh bidang dan termasuk profil terpilih, dalam versi yang sama. Diurutkan dari selisih terendah terhadap rata-rata periode.@else Profil ini adalah seluruh laporan periode, jadi tidak ada kolom pembanding.@endif Bobot tiap jawaban valid sama.</p></div>
    <div class="table-responsive"><table class="table align-middle visualization-aspect-table"><thead><tr><th>Aspek</th><th>Jawaban Valid</th><th>Skor Profil</th>@if($compare)<th>Rata-rata Periode</th><th>Selisih</th>@endif<th>Kategori</th></tr></thead><tbody>
    @forelse($tableAspects as $aspect)<tr><th scope="row" class="fw-semibold">{{ $aspect['name'] }}</th><td>{{ $aspect['count'] }}</td><td>{{ $displayScore($aspect['average_score']) }}</td>@if($compare)<td>{{ $displayScore($aspect['benchmark']) }}</td><td class="text-nowrap" data-aspect-delta>@if($aspect['delta'] !== null)<i class="bi {{ $aspect['delta'] < 0 ? 'bi-arrow-down-short' : 'bi-arrow-up-short' }}" aria-hidden="true"></i>@endif{{ $formatDelta($aspect['delta']) }}</td>@endif<td><span class="visualization-category category-{{ $aspect['category'] }}">{{ $categoryLabels[$aspect['category']] }}</span></td></tr>@empty<tr><td colspan="{{ $compare ? 6 : 4 }}" class="text-muted py-4">Belum ada pertanyaan dalam instrumen.</td></tr>@endforelse
    </tbody></table></div>
</section>
<div class="visualization-secondary">
@include('admin.partials.statistics')
@if($selectedEmployee)
@include('admin.partials.aspect-bands', ['bandsClass' => 'visualization-panel mb-4'])
@endif
<details class="visualization-panel mb-4"><summary class="fw-semibold">Tabel Distribusi Jawaban per Pertanyaan (skor {{ $version->scale_min }}-{{ $version->scale_max }})</summary><div class="table-responsive mt-3"><table class="table table-sm" style="min-width:780px"><thead><tr><th>Pertanyaan</th>@for($i=$version->scale_min;$i<=$version->scale_max;$i++)<th class="text-center">{{ $i }}</th>@endfor<th>Total</th><th>Rata-rata</th><th>Rendah</th></tr></thead><tbody id="question-distribution-rows"></tbody></table></div></details>
@unless($selectedEmployee)
<section class="visualization-panel" aria-labelledby="ranking-heading" id="employee-ranking-section"><div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3"><div><h2 class="h5 fw-bold mb-1" id="ranking-heading">Peringkat Rata-rata Pegawai</h2><p class="small text-muted mb-0">Rata-rata terendah di atas. Garis tegak = rata-rata periode ({{ $displayScore($benchmark['average']) }}). Pilih nama untuk membuka rekap.</p></div><div><label for="low-score-threshold" class="form-label small">Batas laporan rendah</label><input id="low-score-threshold" class="form-control" type="number" value="{{ $threshold }}" min="{{ $version->scale_min }}" max="{{ $version->scale_max }}" step="0.01" style="width:110px"></div></div>
<p class="small text-muted mb-2">Laporan rendah = laporan dengan rata-rata di bawah <span id="current-threshold">{{ $threshold }}</span>.</p>
<ol id="employee-ranking" class="employee-ranking list-unstyled mb-0"></ol>
<button id="employee-ranking-more" type="button" class="btn btn-outline-secondary btn-sm mt-3" hidden></button>
<p id="chart-empty" class="text-muted py-4 mb-0" hidden>Belum ada laporan valid.</p>
</section>
@endunless
<p class="small text-muted mt-4">Kategori dan rumus masih menunggu ketentuan instansi.</p>
</div>
</div>
</div>
@endsection
@push('scripts')
<script id="visualization-data" type="application/json" data-summary-url="{{ route('admin.summary',['unit'=>$selectedPeriod?->work_unit_id,'period'=>$selectedPeriod?->id,'department'=>request('department')]) }}">{!! Illuminate\Support\Js::encode(['employees'=>$chartEmployees,'aspects'=>$aspects->map->only(['id','name']),'selectedEmployee'=>$selectedEmployee,'radarProfile'=>[...$profile,'label'=>$profileLabel],'radarBenchmark'=>$benchmark,'periodAverage'=>$benchmark['average'],'scale'=>['min'=>$version->scale_min,'max'=>$version->scale_max,'low'=>$version->low_boundary,'high'=>$version->high_boundary]]) !!}</script>
@vite('resources/js/admin-dashboard.js')
@endpush
