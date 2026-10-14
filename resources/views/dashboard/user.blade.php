@extends('layouts.app')
@section('page-title', 'Dashboard')

@section('content')
<x-organization-brand />
@include('assessment.period-status')
<div class="hero-bg text-center">
    <div class="container">
        <h1 class="display-5 fw-bold mb-3">Selamat Datang, {{ Auth::user()->name }}</h1>
        <p class="lead mb-0">Platform Penilaian Perilaku Pegawai {{ auth()->user()->workUnit?->name }} Kota Bekasi</p>
        <span class="badge bg-light text-primary mt-3 px-3 py-2 fs-6 rounded-pill shadow-sm">
            {{ optional(Auth::user()->role)->name }} 
            {{ Auth::user()->department ? '- ' . Auth::user()->department->name : '' }}
        </span>
    </div>
</div>
@php
    $completedCount = collect($myAssessments)->intersect($evaluableUsers->pluck('id'))->count();
@endphp
<div class="row g-3 border-top border-bottom py-3 mb-4 dashboard-statistics">
    <div class="col-4"><div class="small text-muted">Target Penilaian</div><div class="h3 fw-bold">{{ $evaluableUsers->count() }}</div></div>
    <div class="col-4"><div class="small text-muted">Sudah Dinilai</div><div class="h3 fw-bold text-success">{{ $completedCount }}</div></div>
    <div class="col-4"><div class="small text-muted">Belum Dinilai</div><div class="h3 fw-bold">{{ $evaluableUsers->count() - $completedCount }}</div></div>
</div>
<a href="{{ route('assessment.index') }}" class="btn btn-primary"><i class="bi bi-pencil-square me-2"></i>Penilaian Pegawai</a>
@endsection
