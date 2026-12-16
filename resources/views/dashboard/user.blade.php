@extends('layouts.app')
@section('page-title', 'Dashboard')
@section('content')
<h1 class="h3 fw-bold mb-2">Dashboard Penilaian</h1>
<p class="text-muted mb-4">Selamat datang, {{ auth()->user()->name }}.</p>
<x-organization-brand />
@include('assessment.period-status')
@php $completedCount=collect($myAssessments)->intersect($evaluableUsers->pluck('id'))->count(); @endphp
<div class="row g-3 dashboard-statistics mb-4">
<div class="col-6 col-lg-4"><x-metric label="Target Penilaian" :value="$evaluableUsers->count()" icon="people" /></div>
<div class="col-6 col-lg-4"><x-metric label="Sudah Dinilai" :value="$completedCount" icon="clipboard-check" tone="green" /></div>
<div class="col-6 col-lg-4"><x-metric label="Belum Dinilai" :value="$evaluableUsers->count()-$completedCount" icon="hourglass-split" tone="amber" /></div>
</div>
<section class="dashboard-band"><h2 class="h5 fw-bold">Tugas Penilaian</h2><p class="text-muted">{{ auth()->user()->role?->name }} &middot; {{ auth()->user()->department?->name??'Lintas Bidang' }}</p><a href="{{ route('assessment.index') }}" class="btn btn-primary"><i class="bi bi-pencil-square me-2"></i>Penilaian Pegawai</a></section>
@isset($leaderSummary)
<section class="dashboard-band mt-4" aria-labelledby="leader-summary-title">
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
<div><h2 class="h5 fw-bold mb-1" id="leader-summary-title">Ringkasan Evaluasi</h2><p class="small text-muted mb-0">{{ $leaderSummary['selectedPeriod']?->name ?? 'Belum ada periode' }} &middot; hanya data agregat, identitas penilai tidak ditampilkan.</p></div>
<div class="d-flex flex-wrap gap-2"><a class="btn btn-outline-primary" href="{{ route('admin.visualizations') }}"><i class="bi bi-bar-chart me-2" aria-hidden="true"></i>Visualisasi</a><a class="btn btn-outline-primary" href="{{ route('admin.summary') }}"><i class="bi bi-table me-2" aria-hidden="true"></i>Rekap &amp; Laporan</a></div>
</div>
@include('admin.partials.statistics', $leaderSummary)
<p class="small text-muted mb-0">Skor dan opini rekomendasi Ya/Tidak dari penilai menjadi bahan pertimbangan; keputusan akhir tetap ditetapkan pimpinan.</p>
</section>
@endisset
@endsection
