@extends('layouts.app')
@section('page-title', 'Dashboard')
@section('content')
<h1 class="h3 fw-bold mb-2">Dashboard {{ auth()->user()->isSuperAdmin() ? 'BKPSDM' : 'Admin OPD' }}</h1>
<p class="text-muted mb-4">{{ auth()->user()->isSuperAdmin() ? 'Ringkasan pelaksanaan lintas perangkat daerah.' : 'Ringkasan pelaksanaan penilaian perangkat daerah Anda.' }}</p>
@unless(auth()->user()->isSuperAdmin())<x-organization-brand :unit="$selectedPeriod?->workUnit" />@endunless
@php
$isSuper=auth()->user()->isSuperAdmin();
$taskCount=$isSuper?$unitSummaries->sum(fn($row)=>$row['period']&&!$row['period']->is_legacy?$row['period']->tasks_count:0):$progressTasks->count();
$completed=$isSuper?$unitSummaries->sum('completed'):$progressTasks->where('completed',true)->count();
@endphp
<div class="row g-3 dashboard-statistics mb-4">
    <div class="col-6 col-xl-3"><x-metric label="OPD Aktif" :value="$units->where('is_active',true)->count()" icon="buildings" /></div>
    <div class="col-6 col-xl-3"><x-metric label="Pegawai" :value="$dashboardEmployeeCount" icon="people" tone="violet" /></div>
    <div class="col-6 col-xl-3"><x-metric label="Tugas Selesai" :value="$completed.' / '.$taskCount" icon="clipboard-check" tone="green" /></div>
    <div class="col-6 col-xl-3"><x-metric label="Progres" :value="($taskCount?round($completed/$taskCount*100):0).'%'" icon="bar-chart" tone="amber" /></div>
</div>
<p class="small text-muted">Progres berdasarkan periode pemantauan masing-masing OPD; skor antarversi tidak digabungkan.</p>
<div class="dashboard-grid">
    <section class="dashboard-band" aria-labelledby="opd-overview-title">
        <h2 class="h5 fw-bold" id="opd-overview-title">{{ $isSuper ? 'Pemantauan Perangkat Daerah' : 'Periode Pemantauan' }}</h2>
        @if($isSuper)
            @forelse($unitSummaries as $overview)
            @php $itemPeriod=$overview['period'];$count=$itemPeriod&&!$itemPeriod->is_legacy?$itemPeriod->tasks_count:0;$percent=$count?round($overview['completed']/$count*100):0; @endphp
            <div class="period-overview">
                <div class="period-overview-copy"><span class="badge {{ $itemPeriod?->status==='open'?'text-bg-success':'text-bg-secondary' }}">{{ $itemPeriod?->status_label??'Belum ada periode' }}</span><div class="fw-semibold mt-2">{{ $overview['unit']->name }}</div><div class="small text-muted">{{ $itemPeriod?->name??'-' }}</div>@if($itemPeriod)<div class="small text-muted">{{ $itemPeriod->version->title }} v{{ $itemPeriod->version->number }} &middot; Skala {{ $itemPeriod->version->scale_min }}-{{ $itemPeriod->version->scale_max }}</div>@endif</div>
                <div class="period-overview-meter">@if($itemPeriod&&!$itemPeriod->is_legacy)<strong class="small text-primary">{{ $percent }}%</strong><div class="progress my-2" role="progressbar" aria-label="Progres {{ $overview['unit']->name }}" aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar" style="width:{{ $percent }}%"></div></div><small class="text-muted">{{ $overview['completed'] }} dari {{ $count }} tugas</small>@else<span class="small text-muted">Progres tidak tersedia</span>@endif</div>
                <a class="btn btn-outline-secondary icon-button" href="{{ route('admin.monitoring',['unit'=>$overview['unit']->id,'period'=>$itemPeriod?->id]) }}" title="Monitoring OPD" aria-label="Monitoring {{ $overview['unit']->name }}"><i class="bi bi-arrow-right"></i></a>
            </div>
            @empty<p class="text-muted">Belum ada perangkat daerah.</p>@endforelse
        @else
            <div class="period-overview"><div class="period-overview-copy"><span class="badge text-bg-secondary">{{ $selectedPeriod?->status_label??'Belum ada periode' }}</span><h3 class="h6 mt-3">{{ $selectedPeriod?->name??'Belum ada periode' }}</h3>@if($selectedPeriod)<p class="small text-muted mb-0">{{ $selectedPeriod->starts_on->translatedFormat('d M Y') }} - {{ $selectedPeriod->ends_on->translatedFormat('d M Y') }} WIB</p>@endif</div><a class="btn btn-outline-secondary icon-button" href="{{ route('admin.monitoring',['period'=>$selectedPeriod?->id]) }}" title="Monitoring" aria-label="Monitoring periode"><i class="bi bi-arrow-right"></i></a></div>
        @endif
    </section>
    <section class="dashboard-band"><h2 class="h5 fw-bold">Akses Cepat</h2>
        <a class="quick-link" href="{{ route('admin.monitoring') }}"><i class="bi bi-list-check"></i><span><strong>Monitoring Penilaian</strong><small>Progres dan tugas per penilai</small></span><i class="bi bi-chevron-right"></i></a>
        <a class="quick-link" href="{{ route('admin.visualizations') }}"><i class="bi bi-bar-chart"></i><span><strong>Visualisasi Penilaian</strong><small>Hasil dalam skala instrumen</small></span><i class="bi bi-chevron-right"></i></a>
        <a class="quick-link" href="{{ route('admin.summary') }}"><i class="bi bi-table"></i><span><strong>Rekap &amp; Laporan</strong><small>Rincian hasil dan ekspor</small></span><i class="bi bi-chevron-right"></i></a>
        @if($isSuper)<a class="quick-link" href="{{ route('admin.periods.index') }}"><i class="bi bi-calendar-range"></i><span><strong>Kelola Periode</strong><small>Jadwal, instrumen, dan peserta</small></span><i class="bi bi-chevron-right"></i></a>@endif
    </section>
</div>
<section class="dashboard-band">
<h2 class="h5 fw-bold mb-3">Hasil Periode Terpilih</h2>
@include('admin.partials.report-filters')
@include('admin.partials.statistics')
<p class="small text-muted mb-4">Rumus dan aturan rekomendasi menunggu konfirmasi instansi.</p>
</section>
<section class="dashboard-band" aria-labelledby="recent-assessments-title">
<h2 class="h5 fw-bold" id="recent-assessments-title">Penilaian Terbaru</h2>
<ul class="list-unstyled">@forelse($assessments->take(5) as $assessment)<li class="d-flex flex-wrap justify-content-between gap-2 py-3 border-bottom"><span class="fw-semibold">{{ $assessment->evaluatee_name??$assessment->evaluatee->name }}</span><span class="small text-muted">{{ $assessment->created_at->timezone('Asia/Jakarta')->translatedFormat('d M Y') }} WIB</span></li>@empty<li class="text-muted py-3">Belum ada penilaian.</li>@endforelse</ul>
</section>
@endsection
