@extends('layouts.app')
@section('page-title', 'Dashboard')

@section('content')
<x-organization-brand :unit="$selectedPeriod?->workUnit" />
<h2 class="h3 fw-bold mb-2">Dashboard {{ auth()->user()->isSuperAdmin() ? 'BKPSDM' : 'Admin OPD' }}</h2>
<p class="text-muted small mb-4">Rumus dan aturan rekomendasi menunggu konfirmasi instansi.</p>
@include('admin.partials.report-filters')
@if(auth()->user()->isSuperAdmin())
<section class="mb-4 border-top pt-3">
<h3 class="h5 fw-bold">Pemantauan Perangkat Daerah</h3>
<div class="table-responsive"><table class="table align-middle" style="min-width:720px"><thead><tr><th>OPD</th><th>Periode / Instrumen</th><th>Status</th><th>Tugas Selesai</th><th>Monitoring</th></tr></thead><tbody>
@foreach($unitSummaries as $overview)
<tr><td class="fw-semibold">{{ $overview['unit']->name }}</td><td>{{ $overview['period']?->name ?? '-' }}<div class="small text-muted">{{ $overview['period']?->version?->title ?? '-' }} @if($overview['period'])v{{ $overview['period']->version->number }} · Skala {{ $overview['period']->version->scale_min }}-{{ $overview['period']->version->scale_max }}@endif</div></td><td>{{ $overview['period']?->status_label ?? 'Belum ada periode' }}</td><td>{{ $overview['period'] && !$overview['period']->is_legacy ? $overview['completed'].' / '.$overview['period']->tasks_count : '-' }}</td><td><a class="btn btn-outline-secondary icon-button" href="{{ route('admin.monitoring',['unit'=>$overview['unit']->id,'period'=>$overview['period']?->id]) }}" title="Monitoring OPD" aria-label="Monitoring {{ $overview['unit']->name }}"><i class="bi bi-arrow-right"></i></a></td></tr>
@endforeach
</tbody></table></div>
</section>
@endif
@if($selectedPeriod && !$selectedPeriod->is_legacy)
@php $completed = $progressTasks->where('completed', true)->count(); $taskCount = $progressTasks->count(); @endphp
<div class="border-top border-bottom py-3 mb-4 d-flex flex-wrap align-items-center justify-content-between gap-3"><div><div class="fw-semibold">{{ $selectedPeriod->name }}</div><div class="small text-muted">{{ $selectedPeriod->status_label }} &middot; Tenggat {{ $selectedPeriod->ends_on->format('d M Y') }} WIB</div></div><div><strong>{{ $completed }}/{{ $taskCount }}</strong> tugas selesai ({{ $taskCount ? round($completed / $taskCount * 100) : 0 }}%)</div><a href="{{ route('admin.monitoring', ['period' => $selectedPeriod->id]) }}" class="btn btn-outline-secondary"><i class="bi bi-list-check me-2"></i>Monitoring</a></div>
@else
<div class="border-top border-bottom py-3 mb-4 d-flex flex-wrap align-items-center justify-content-between gap-3"><span class="text-muted">Data historis: {{ $selectedPeriod?->name ?? 'Belum ada periode' }}</span>@if(auth()->user()->isSuperAdmin())<a href="{{ route('admin.periods.index') }}" class="btn btn-outline-secondary"><i class="bi bi-calendar-range me-2"></i>Kelola Periode</a>@endif</div>
@endif
@include('admin.partials.statistics')
<div class="d-grid gap-0 mb-4">
    <a class="d-flex align-items-center justify-content-between py-3 border-bottom text-decoration-none text-body" href="{{ route('admin.visualizations') }}"><span><i class="bi bi-bullseye me-2 text-success"></i>Visualisasi Penilaian</span><i class="bi bi-arrow-right"></i></a>
    <a class="d-flex align-items-center justify-content-between py-3 border-bottom text-decoration-none text-body" href="{{ route('admin.summary') }}"><span><i class="bi bi-bar-chart me-2 text-success"></i>Rekap Nilai Pegawai</span><i class="bi bi-arrow-right"></i></a>
    <a class="d-flex align-items-center justify-content-between py-3 border-bottom text-decoration-none text-body" href="{{ route('admin.reports') }}"><span><i class="bi bi-file-earmark-text me-2 text-success"></i>Laporan Penilaian</span><i class="bi bi-arrow-right"></i></a>
</div>
<h3 class="h5 fw-bold">Penilaian Terbaru</h3>
<ul class="list-unstyled">
    @forelse($assessments->take(5) as $assessment)
        <li class="d-flex flex-wrap justify-content-between gap-2 py-3 border-bottom"><span class="fw-semibold">{{ $assessment->evaluatee_name ?? $assessment->evaluatee->name }}</span><span class="small text-muted">{{ $assessment->created_at->format('d M Y') }}</span></li>
    @empty
        <li class="text-muted py-3">Belum ada penilaian.</li>
    @endforelse
</ul>
@endsection
