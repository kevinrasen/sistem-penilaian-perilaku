@extends('layouts.app')
@section('page-title', 'Penilaian Perilaku')

@section('content')
<h1 class="h3 fw-bold mb-2">Penilaian Perilaku</h1>
<p class="text-muted mb-4">Pegawai yang ditugaskan untuk Anda nilai pada periode ini. Setiap pegawai dinilai satu kali per periode.</p>
@include('assessment.period-status')
@php $doneCount = collect($myAssessments)->intersect($evaluableUsers->pluck('id'))->count(); @endphp
<section class="dashboard-band target-panel" id="employee-list" aria-labelledby="target-list-title">
    <div class="panel-head"><h2 id="target-list-title">Daftar Pegawai yang Dapat Dinilai</h2><p>{{ $evaluableUsers->count() }} pegawai &middot; {{ $doneCount }} selesai dinilai. Anda menilai sesama pegawai, atasan, atau bawahan sesuai jenjang jabatan.</p></div>
    @if($evaluableUsers->isNotEmpty())
    <ul class="task-list">
        @foreach($evaluableUsers as $target)
        <li class="target-row">
            <x-avatar :user="$target" :size="40" />
            <span class="task-row-copy"><a href="{{ route('profile.show', $target) }}">{{ $target->name }}</a><small>{{ optional($target->role)->name }} &middot; {{ optional($target->department)->name ?? 'Semua Bidang' }}</small></span>
            @if(in_array($target->id, $myAssessments))
                <span class="badge text-bg-success"><i class="bi bi-check-circle me-1" aria-hidden="true"></i>Selesai Dinilai</span>
            @else
                <a href="{{ route('assessment.create', $target->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil-square me-1" aria-hidden="true"></i>Beri Penilaian</a>
            @endif
        </li>
        @endforeach
    </ul>
    @else
    <div class="empty-state"><span class="icon-tile" aria-hidden="true"><i class="bi bi-inbox"></i></span><p class="mb-0 text-muted">Tidak ada pegawai yang berhak Anda nilai pada saat ini.</p></div>
    @endif
</section>
@endsection
