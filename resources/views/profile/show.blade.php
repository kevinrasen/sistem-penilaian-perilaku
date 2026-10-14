@extends('layouts.app')
@section('page-title', 'Profil Pegawai')
@section('content')
<div class="profile-content">
    <div class="d-flex align-items-start gap-3 border-bottom pb-4 mb-4">
        <x-avatar :user="$user" :size="88" />
        <div style="min-width: 0">
            <h1 class="h3 fw-bold mb-1">{{ $user->name }}</h1>
            @if($user->nickname)<p class="mb-2 text-muted">{{ $user->nickname }}</p>@endif
            <p class="mb-1">{{ $user->role?->name ?? 'Jabatan belum ditetapkan' }}</p>
            <p class="text-muted mb-0">{{ $user->department?->name ?? 'Semua Bidang' }}</p>
        </div>
    </div>
    <p class="text-muted">{{ $user->workUnit?->name ?? 'BKPSDM' }}</p>
    @if(auth()->id() === $user->id || auth()->user()->isMonitor())
        <dl class="row"><dt class="col-sm-4">NIP</dt><dd class="col-sm-8">{{ $user->nip ?: '-' }}</dd></dl>
    @endif
    @if(auth()->id() === $user->id)
        <dl class="row border-top pt-3 mt-4"><dt class="col-sm-4">Email</dt><dd class="col-sm-8">{{ $user->email }}</dd><dt class="col-sm-4">Nomor Telepon</dt><dd class="col-sm-8">{{ $user->phone ?: '-' }}</dd></dl>
    @endif
    <div class="d-flex flex-wrap gap-2 mt-4">
        @if(auth()->id() === $user->id)
            <a href="{{ route('profile.edit') }}" class="btn btn-primary"><i class="bi bi-pencil-square me-2"></i>Ubah Profil</a>
        @elseif($canAssess)
            <a href="{{ route('assessment.create', $user) }}" class="btn btn-primary"><i class="bi bi-pencil-square me-2"></i>Beri Penilaian</a>
        @endif
        <a href="{{ auth()->user()->isMonitor() ? route('admin.summary') : route('assessment.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-2"></i>{{ auth()->user()->isMonitor() ? 'Rekap Nilai Pegawai' : 'Daftar Pegawai' }}</a>
    </div>
</div>
@endsection
