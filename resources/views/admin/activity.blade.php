@extends('layouts.app')
@section('page-title', 'Log Aktivitas')
@section('content')
<h1 class="h3 fw-bold mb-2">Log Aktivitas</h1>
<p class="text-muted mb-4">Catatan proses penting untuk pengendalian sistem. Log hanya dapat dibaca, dan tidak memuat skor, target penilaian, atau identitas penilai.</p>
<x-form-errors />
<form method="GET" class="row g-2 align-items-end mb-4">
    @if(auth()->user()->isSuperAdmin())
    <div class="col-md-2"><label for="unit" class="form-label small">OPD</label><select id="unit" name="unit" class="form-select"><option value="">Semua OPD</option>@foreach($units as $unit)<option value="{{ $unit->id }}" @selected(request('unit') == $unit->id)>{{ $unit->name }}</option>@endforeach</select></div>
    @endif
    <div class="col-md-3"><label for="q" class="form-label small">Pengguna / Aktivitas</label><input id="q" name="q" class="form-control" value="{{ request('q') }}" maxlength="100" placeholder="Cari nama atau aktivitas"></div>
    <div class="col-md-2"><label for="category" class="form-label small">Kategori</label><select id="category" name="category" class="form-select"><option value="">Semua Kategori</option>@foreach($categories as $key => $label)<option value="{{ $key }}" @selected(request('category') === $key)>{{ $label }}</option>@endforeach</select></div>
    <div class="col-md-2"><label for="from" class="form-label small">Dari Tanggal</label><input type="date" id="from" name="from" class="form-control" value="{{ request('from') }}"></div>
    <div class="col-md-2"><label for="to" class="form-label small">Sampai Tanggal</label><input type="date" id="to" name="to" class="form-control" value="{{ request('to') }}"></div>
    <div class="col-md-1"><button class="btn btn-outline-secondary w-100"><i class="bi bi-funnel" aria-hidden="true"></i><span class="visually-hidden">Terapkan</span></button></div>
</form>
<div class="card shadow-sm border-0">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table align-middle">
                <thead class="table-light">
                    <tr>
                        <th scope="col">Waktu (WIB)</th>
                        <th scope="col">Pengguna</th>
                        <th scope="col">Kategori</th>
                        <th scope="col">Aktivitas</th>
                        @if(auth()->user()->isSuperAdmin())<th scope="col">OPD</th>@endif
                        <th scope="col">Alamat IP</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                        <tr data-log-action="{{ $log->category }}.{{ $log->action }}">
                            <td class="text-nowrap small">{{ $log->created_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i:s') }}</td>
                            <td>{{ $log->user_name ?? 'Tamu' }}</td>
                            <td><span class="badge text-bg-light text-nowrap">{{ $categories[$log->category] ?? $log->category }}</span></td>
                            <td>
                                {{ $log->description }}
                                @if ($summary = $log->changeSummary())
                                    <div class="small text-muted">{{ $summary }}</div>
                                @endif
                            </td>
                            @if(auth()->user()->isSuperAdmin())<td class="small text-muted">{{ $log->workUnit?->name ?? 'Lintas OPD' }}</td>@endif
                            <td class="small text-muted">{{ $log->ip_address ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-5">Belum ada aktivitas yang sesuai filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $logs->links() }}</div>
    </div>
</div>
@endsection
