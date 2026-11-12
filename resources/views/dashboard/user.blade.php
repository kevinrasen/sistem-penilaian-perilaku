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
@endsection
