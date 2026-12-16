@extends('layouts.app')
@section('page-title', 'Periode Penilaian')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div><h1 class="h3 fw-bold mb-2">Periode Penilaian</h1><p class="text-muted mb-0">Jadwal, peserta, dan progres penilaian tiap perangkat daerah.</p></div>
    <a class="btn btn-primary" href="{{ route('admin.periods.create') }}"><i class="bi bi-plus-lg me-2"></i>Buat Periode</a>
</div>
<x-form-errors />
<form method="GET" class="period-toolbar">
    @if(auth()->user()->isSuperAdmin())<div><label for="period-unit" class="form-label">Perangkat Daerah</label><select id="period-unit" name="unit" class="form-select"><option value="">Semua OPD</option>@foreach($units as $unit)<option value="{{ $unit->id }}" @selected(request('unit') == $unit->id)>{{ $unit->name }}</option>@endforeach</select></div>@endif
    <button class="btn btn-outline-secondary"><i class="bi bi-funnel me-2"></i>Terapkan</button>
</form>
<div class="period-grid">
@forelse($periods as $period)
    @php
        $completed = (int) $completedCounts->get($period->id, 0);
        $hasProgress = !$period->is_legacy && $period->status !== 'draft' && $period->tasks_count > 0;
        $percent = $hasProgress ? round($completed / $period->tasks_count * 100, 1) : null;
        $statusClass = match($period->status) {'open'=>'text-bg-success', 'draft'=>'period-draft', 'closed'=>'period-closed', default=>'text-bg-secondary'};
    @endphp
    <article class="period-card" aria-labelledby="period-title-{{ $period->id }}">
        <div class="d-flex justify-content-between align-items-center gap-2 mb-2"><span class="badge {{ $statusClass }}">{{ $period->status_label }}</span><i class="bi bi-calendar-range text-muted" aria-hidden="true"></i></div>
        <h2 class="h6 fw-bold mb-1" id="period-title-{{ $period->id }}">{{ $period->name }}</h2>
        <p class="small text-muted mb-3">{{ $period->workUnit?->name }}</p>
        <dl class="period-details">
            <div><dt>Jadwal (WIB)</dt><dd>{{ $period->starts_on->translatedFormat('d M Y') }} - {{ $period->ends_on->translatedFormat('d M Y') }}</dd></div>
            <div><dt>Instrumen</dt><dd>{{ $period->version?->title }} &middot; v{{ $period->version?->number }}<br>Skala {{ $period->version?->scale_min }}-{{ $period->version?->scale_max }}</dd></div>
            <div><dt>Peserta</dt><dd>{{ $period->is_legacy ? 'Arsip awal' : $period->participants_count.' pegawai' }}</dd></div>
            <div><dt>Laporan Masuk</dt><dd>{{ $period->assessments_count }}</dd></div>
        </dl>
        <div class="period-progress">
            @if($hasProgress)
                <div class="d-flex flex-wrap justify-content-between gap-2 mb-2"><strong class="text-primary">{{ number_format($percent, 1, ',', '.') }}% selesai</strong><small class="text-muted">{{ $completed }}/{{ $period->tasks_count }} tugas</small></div>
                <div class="progress" role="progressbar" aria-label="Progres {{ $period->name }}" aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar" style="width:{{ $percent }}%"></div></div>
            @else<p class="small text-muted mb-0">{{ $period->is_legacy ? 'Progres tugas arsip tidak tersedia.' : ($period->status === 'draft' ? 'Tugas dibuat saat periode dibuka.' : 'Belum ada tugas penilaian.') }}</p>@endif
        </div>
        <div class="period-actions">
            @if(!$period->is_legacy && $period->status !== 'archived')<a href="{{ route('admin.periods.edit', $period) }}" class="btn btn-outline-secondary icon-button" title="Ubah periode" aria-label="Ubah periode {{ $period->name }}"><i class="bi bi-pencil-square"></i></a>@endif
            @if(!$period->is_legacy)
                @foreach(match($period->status) {'draft'=>['open'=>'Buka Periode'], 'open'=>['closed'=>'Tutup Periode'], 'closed'=>['open'=>'Buka Kembali', 'archived'=>'Arsipkan'], default=>[]} as $status => $label)
                    <form method="POST" action="{{ route('admin.periods.transition', $period) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="{{ $status }}"><button class="btn {{ $period->status === 'draft' ? 'btn-primary' : 'btn-outline-secondary' }}">{{ $label }}</button></form>
                @endforeach
            @endif
            <a href="{{ route('admin.monitoring', ['period'=>$period->id]) }}" class="btn btn-outline-secondary icon-button" title="Monitoring periode" aria-label="Monitoring {{ $period->name }}"><i class="bi bi-list-check"></i></a>
            <a href="{{ route('admin.summary', ['period'=>$period->id]) }}" class="btn btn-outline-secondary icon-button" title="Rekap periode" aria-label="Rekap {{ $period->name }}"><i class="bi bi-table"></i></a>
        </div>
    </article>
@empty
    <div class="period-empty"><h2 class="h5">{{ request('unit') ? 'Belum ada periode untuk OPD ini.' : 'Belum ada periode penilaian.' }}</h2><p class="text-muted">{{ request('unit') ? 'Pilih OPD lain atau buat periode untuk perangkat daerah ini.' : 'Buat periode untuk menentukan jadwal, instrumen, dan peserta.' }}</p><a href="{{ route('admin.periods.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-2"></i>Buat Periode</a></div>
@endforelse
</div>
<div class="mt-4">{{ $periods->links() }}</div>
@endsection
