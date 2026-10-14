@extends('layouts.app')
@section('page-title', 'Periode Penilaian')
@section('content')
<div class="d-flex flex-wrap justify-content-between gap-3 mb-4"><h1 class="h3 fw-bold mb-0">Periode Penilaian</h1><a class="btn btn-primary" href="{{ route('admin.periods.create') }}"><i class="bi bi-plus-lg me-2"></i>Tambah Periode</a></div>
<x-form-errors />
<div class="table-responsive"><table class="table align-middle" style="min-width: 880px"><thead><tr><th>Periode</th><th>Jadwal (WIB)</th><th>Status</th><th>Peserta</th><th>Laporan</th><th>Aksi</th></tr></thead><tbody>
@forelse($periods as $period)
<tr><td class="fw-semibold">{{ $period->name }}<div class="small text-muted fw-normal">{{ $period->workUnit?->name }} &middot; {{ $period->version?->title }} v{{ $period->version?->number }}</div></td><td class="small text-nowrap">{{ $period->starts_on->format('d M Y') }}<br>{{ $period->ends_on->format('d M Y') }}</td><td><span class="badge {{ $period->status === 'open' ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $period->status_label }}</span></td><td>{{ $period->is_legacy ? '-' : $period->participants_count }}</td><td>{{ $period->assessments_count }}</td><td><div class="d-flex gap-2 flex-wrap">
@if($period->status === 'draft')<a href="{{ route('admin.periods.edit', $period) }}" class="btn btn-outline-secondary icon-button" title="Ubah periode" aria-label="Ubah periode"><i class="bi bi-pencil-square"></i></a>@endif
@if(!$period->is_legacy)
@foreach(match($period->status) { 'draft' => ['open' => 'Buka'], 'open' => ['closed' => 'Tutup'], 'closed' => ['open' => 'Buka Kembali', 'archived' => 'Arsipkan'], default => [] } as $status => $label)
<form method="POST" action="{{ route('admin.periods.transition', $period) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="{{ $status }}"><button type="submit" class="btn btn-sm btn-outline-{{ $status === 'open' ? 'success' : 'secondary' }}">{{ $label }}</button></form>
@endforeach
@endif
<a href="{{ route('admin.monitoring', ['period' => $period->id]) }}" class="btn btn-outline-secondary icon-button" title="Monitoring periode" aria-label="Monitoring periode"><i class="bi bi-list-check"></i></a>
<a href="{{ route('admin.summary', ['period' => $period->id]) }}" class="btn btn-outline-secondary icon-button" title="Rekap periode" aria-label="Rekap periode"><i class="bi bi-table"></i></a>
</div></td></tr>
@empty<tr><td colspan="6" class="text-center py-4">Belum ada periode.</td></tr>@endforelse
</tbody></table></div>
{{ $periods->links() }}
@endsection
