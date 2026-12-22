@extends('layouts.app')
@section('page-title', 'Dashboard')
@section('content')
<h1 class="h3 fw-bold mb-2">Selamat datang, {{ auth()->user()->name }}</h1>
<p class="text-muted mb-4">Dashboard penilaian &middot; selesaikan tugas penilaian pada periode yang sedang berlangsung.</p>
<x-organization-brand />
@include('assessment.period-status', ['showTaskLink' => true])
@php
    $completedCount=collect($myAssessments)->intersect($evaluableUsers->pluck('id'))->count();
    $pendingTargets=$evaluableUsers->whereNotIn('id',$myAssessments)->values();
@endphp
<div class="row g-3 dashboard-statistics mb-4">
<div class="col-6 col-lg-4"><x-metric label="Target Penilaian" :value="$evaluableUsers->count()" icon="people" /></div>
<div class="col-6 col-lg-4"><x-metric label="Sudah Dinilai" :value="$completedCount" icon="clipboard-check" tone="green" /></div>
<div class="col-6 col-lg-4"><x-metric label="Belum Dinilai" :value="$evaluableUsers->count()-$completedCount" icon="hourglass-split" tone="amber" /></div>
</div>
<section class="dashboard-band" aria-labelledby="task-list-title">
    <div class="panel-head"><h2 id="task-list-title">Tugas Penilaian</h2><p>{{ auth()->user()->role?->name }} &middot; {{ auth()->user()->department?->name??'Lintas Bidang' }}</p></div>
    @if($pendingTargets->isNotEmpty())
    <ul class="task-list">
        @foreach($pendingTargets->take(5) as $target)
        <li><a class="task-row" href="{{ route('assessment.create', $target->id) }}"><x-avatar :user="$target" :size="38" /><span class="task-row-copy"><strong>{{ $target->name }}</strong><small>{{ $target->role?->name }} &middot; {{ $target->department?->name ?? 'Semua Bidang' }}</small></span><span class="task-row-action">Beri penilaian<i class="bi bi-chevron-right ms-2" aria-hidden="true"></i></span></a></li>
        @endforeach
    </ul>
    @else
    <p class="text-muted mb-0">{{ $evaluableUsers->isNotEmpty() ? 'Tidak ada tugas yang tertunda. Terima kasih sudah menyelesaikan penilaian.' : 'Belum ada pegawai yang ditugaskan untuk Anda nilai.' }}</p>
    @endif
    <div class="panel-foot"><a href="{{ route('assessment.index') }}" class="btn btn-outline-secondary"><i class="bi bi-people me-2" aria-hidden="true"></i>Lihat semua di Penilaian Pegawai</a></div>
</section>
@isset($leaderSummary)
<section class="dashboard-band" aria-labelledby="leader-summary-title">
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
<div><h2 class="h5 fw-bold mb-1" id="leader-summary-title">Ringkasan Evaluasi</h2><p class="small text-muted mb-0">{{ $leaderSummary['selectedPeriod']?->name ?? 'Belum ada periode' }} &middot; hanya data agregat, identitas penilai tidak ditampilkan.</p></div>
<div class="d-flex flex-wrap gap-2"><a class="btn btn-outline-primary" href="{{ route('admin.visualizations') }}"><i class="bi bi-bar-chart me-2" aria-hidden="true"></i>Visualisasi</a><a class="btn btn-outline-primary" href="{{ route('admin.summary') }}"><i class="bi bi-table me-2" aria-hidden="true"></i>Rekap &amp; Laporan</a></div>
</div>
@include('admin.partials.statistics', $leaderSummary)
<p class="small text-muted mb-0">Skor dan opini rekomendasi Ya/Tidak dari penilai menjadi bahan pertimbangan; keputusan akhir tetap ditetapkan pimpinan.</p>
</section>
@endisset
@endsection
