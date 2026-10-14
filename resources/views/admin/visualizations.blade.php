@extends('layouts.app')
@section('page-title','Visualisasi Penilaian')
@section('content')
<h1 class="h3 fw-bold mb-4">Visualisasi Penilaian</h1>
@include('admin.partials.report-filters')
<div id="visualization-loading" class="text-muted py-5" role="status" hidden>Memuat visualisasi...</div>
<div class="visualization-body">
<p class="small text-muted">{{ $selectedPeriod?->workUnit->name??'-' }} &middot; {{ $selectedPeriod?->name??'Belum ada periode' }} &middot; {{ $version->title }} v{{ $version->number }} &middot; Skala {{ $version->scale_min }}-{{ $version->scale_max }}</p>
<h2 class="h5 fw-bold">{{ $selectedEmployee ? ($employees->firstWhere('id',$selectedEmployee)?->name??'Pegawai terpilih') : 'Seluruh Pegawai' }}</h2>
@include('admin.partials.statistics')
@if($selectedEmployee)
@php $summary=$summaries->first(); @endphp
<div class="row g-3 border-bottom pb-3 mb-4"><div class="col-sm-6"><span class="small text-muted">Rata-rata / {{ $version->scale_max }}</span><div class="h4 fw-bold">{{ $summary && $summary['average_score']!==null ? number_format($summary['average_score'],2,',','.') : '-' }}</div></div><div class="col-sm-6"><span class="small text-muted">Pendapat Penilai: Naik Jabatan</span><div class="h5">Ya {{ $summary['recommendation_yes']??0 }} / Tidak {{ $summary['recommendation_no']??0 }}</div></div></div>
@endif
<section class="border-bottom pb-4 mb-4"><h3 class="h5 fw-bold">Profil Aspek Pegawai</h3>
@if(!$selectedEmployee)<p class="text-muted py-3">Pilih satu pegawai untuk melihat spider chart.</p>
@elseif(!$summaries->contains(fn($s)=>$s['evaluator_count']>0))<p class="text-muted py-3">Belum ada laporan valid untuk pegawai ini.</p>
@else<div class="bubble-chart-container"><canvas id="employee-radar-chart" role="img" aria-label="Rata-rata per aspek pegawai. Angka terperinci tersedia pada tabel berikut."></canvas></div>
<details class="mt-3"><summary class="fw-semibold">Rata-rata per Aspek</summary><div class="table-responsive mt-3"><table class="table table-sm"><thead><tr><th>Aspek</th><th class="text-end">Rata-rata</th></tr></thead><tbody>@foreach($summaries->first()['aspects'] as $aspect)<tr><th class="fw-normal">{{ $aspect['name'] }}</th><td class="text-end">{{ $aspect['average_score'] === null ? '-' : number_format($aspect['average_score'],2,',','.') }}</td></tr>@endforeach</tbody></table></div></details>@endif
</section>
<section class="border-bottom pb-4 mb-4"><h3 class="h5 fw-bold">Sebaran Jawaban per Pertanyaan</h3><p class="small text-muted"><span id="question-report-count">0</span> laporan valid. Luas bubble menunjukkan jumlah jawaban.</p>
<div class="d-flex flex-wrap gap-3 small mb-3"><span><span class="scale-dot" style="background:#b92e3c"></span>Rendah &lt; {{ $version->low_boundary }}</span><span><span class="scale-dot" style="background:#d7a21c"></span>Menengah &lt; {{ $version->high_boundary }}</span><span><span class="scale-dot" style="background:#198754"></span>Tinggi &ge; {{ $version->high_boundary }}</span></div>
<div class="overflow-auto" id="question-chart-scroll" tabindex="0" role="region" aria-label="Sebaran per pertanyaan"><div class="question-chart-container"><canvas id="question-bubble-chart" role="img" aria-label="Distribusi nilai per pertanyaan"></canvas></div></div><p id="question-empty" class="text-muted py-4" hidden>Belum ada laporan valid.</p>
<details class="mt-3"><summary class="fw-semibold">Tabel Distribusi Jawaban</summary><div class="table-responsive mt-3"><table class="table table-sm" style="min-width:780px"><thead><tr><th>Pertanyaan</th>@for($i=$version->scale_min;$i<=$version->scale_max;$i++)<th class="text-center">{{ $i }}</th>@endfor<th>Total</th><th>Rata-rata</th><th>Rendah</th></tr></thead><tbody id="question-distribution-rows"></tbody></table></div></details>
</section>
<section><div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3"><div><h3 class="h5 fw-bold">Sebaran Penilaian Pegawai</h3><p class="small text-muted mb-0">Luas bubble: jumlah laporan dengan rata-rata di bawah <span id="current-threshold">{{ $threshold }}</span>.</p></div><div><label for="low-score-threshold" class="form-label small">Batas Eksplorasi</label><input id="low-score-threshold" class="form-control" type="number" value="{{ $threshold }}" min="{{ $version->scale_min }}" max="{{ $version->scale_max }}" step="0.01" style="width:110px"></div></div>
<div class="row g-4"><div class="col-lg-8"><div class="bubble-chart-container"><canvas id="employee-bubble-chart" role="img" aria-label="Sebaran rata-rata pegawai dan jumlah penilai"></canvas></div><p id="chart-empty" class="text-muted py-4" hidden>Belum ada laporan valid.</p></div><div class="col-lg-4"><h4 class="h6 fw-bold">Laporan Rendah Terbanyak</h4><ul id="low-score-ranking" class="list-unstyled"></ul><p id="ranking-empty" class="small text-muted" hidden>Tidak ada laporan di bawah batas.</p></div></div></section>
<p class="small text-muted mt-4">Kategori dan rumus masih menunggu ketentuan instansi.</p>
</div>
@endsection
@push('scripts')
<script id="visualization-data" type="application/json" data-summary-url="{{ route('admin.summary',['unit'=>$selectedPeriod?->work_unit_id,'period'=>$selectedPeriod?->id,'department'=>request('department')]) }}">{!! Illuminate\Support\Js::encode(['employees'=>$chartEmployees,'aspects'=>$aspects->map->only(['id','name']),'selectedEmployee'=>$selectedEmployee,'scale'=>['min'=>$version->scale_min,'max'=>$version->scale_max,'low'=>$version->low_boundary,'high'=>$version->high_boundary]]) !!}</script>
@vite('resources/js/admin-dashboard.js')
@endpush
