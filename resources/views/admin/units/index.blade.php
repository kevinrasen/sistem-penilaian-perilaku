@extends('layouts.app')
@section('page-title', 'Perangkat Daerah')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4"><div><h1 class="h3 fw-bold mb-2">Perangkat Daerah</h1><p class="text-muted mb-0">Kelola OPD dan subunit tanpa menghapus riwayat.</p></div><a href="{{ route('admin.units.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-2"></i>Tambah OPD</a></div><x-form-errors />
<div class="unit-workspace">
<nav class="unit-directory" aria-label="Daftar OPD"><div class="unit-panel-heading"><h2 class="h5 mb-1">Daftar OPD</h2><small class="text-muted">{{ $units->count() }} perangkat daerah</small></div>
@forelse($units as $entry)
<a href="{{ route('admin.units.index',['unit'=>$entry->id]) }}" @class(['unit-option','is-selected'=>$selectedUnit?->is($entry)]) @if($selectedUnit?->is($entry)) aria-current="true" @endif><span class="unit-avatar">@if($entry->logo_path)<img src="{{ route('organization.logo', $entry) }}" alt="" width="38" height="38" style="object-fit:contain;max-width:100%">@else<i class="bi bi-building" aria-hidden="true"></i>@endif</span><span class="unit-option-copy"><strong>{{ $entry->name }}</strong><small>{{ $entry->code }} &middot; {{ $entry->departments->count() }} subunit</small>@if($entry->institution_code)<small>{{ $entry->institution_code }}{{ str_starts_with($entry->institution_code, 'DEMO-') ? ' (dummy)' : '' }}</small>@endif</span><span class="badge {{ $entry->is_active?'text-bg-success':'text-bg-secondary' }}">{{ $entry->is_active?'Aktif':'Nonaktif' }}</span></a>
@empty<p class="text-muted p-4">Belum ada perangkat daerah.</p>@endforelse
</nav>
<div class="unit-detail">
@foreach($units as $unit)
@continue(!$selectedUnit?->is($unit))
<section aria-label="Detail perangkat daerah"><div class="unit-panel-heading d-flex flex-wrap justify-content-between align-items-center gap-3"><div><h2 class="h5 mb-1">{{ $unit->name }}</h2><span class="small text-muted">{{ $unit->code }} &middot; Kode unik global</span></div><div class="d-flex flex-wrap gap-2"><a class="btn btn-outline-secondary icon-button" href="{{ route('admin.units.edit',$unit) }}" aria-label="Ubah OPD {{ $unit->name }}" title="Ubah OPD"><i class="bi bi-pencil-square"></i></a><form method="POST" action="{{ route('admin.units.update',$unit) }}">@csrf @method('PUT')<input type="hidden" name="code" value="{{ $unit->code }}"><input type="hidden" name="name" value="{{ $unit->name }}"><input type="hidden" name="is_active" value="{{ $unit->is_active?0:1 }}"><button class="btn btn-outline-secondary">{{ $unit->is_active?'Nonaktifkan':'Aktifkan' }}</button></form>@if($unit->is_active)<button class="btn btn-primary" type="button" data-bs-toggle="collapse" data-bs-target="#new-subunit" aria-expanded="false" aria-controls="new-subunit"><i class="bi bi-plus-lg me-2"></i>Subunit</button>@endif</div></div>
<div class="table-responsive"><table class="table align-middle"><thead><tr><th>Kode Subunit</th><th>Nama Subunit</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
@foreach($unit->departments as $department)<tr><td>{{ $department->code }}</td><td>{{ $department->name }}</td><td>{{ $department->is_active ? 'Aktif' : 'Nonaktif' }}</td><td><button class="btn btn-outline-secondary icon-button" type="button" data-bs-toggle="collapse" data-bs-target="#department-{{ $department->id }}" title="Ubah subunit" aria-label="Ubah {{ $department->name }}"><i class="bi bi-pencil-square"></i></button></td></tr>
<tr class="collapse" id="department-{{ $department->id }}"><td colspan="4"><form class="row g-2 align-items-end" method="POST" action="{{ route('admin.units.department',$unit) }}">@csrf<input type="hidden" name="id" value="{{ $department->id }}"><div class="col-md-3"><label class="form-label small">Kode<input class="form-control" name="code" required value="{{ $department->code }}"></label></div><div class="col-md-5"><label class="form-label small">Nama<input class="form-control" name="name" required value="{{ $department->name }}"></label></div><div class="col-md-2"><input type="hidden" name="is_active" value="0"><label class="form-check"><input type="checkbox" name="is_active" value="1" class="form-check-input" @checked($department->is_active)>Aktif</label></div><div class="col-md-2"><button class="btn btn-primary">Simpan</button></div></form></td></tr>@endforeach
</tbody></table></div>
@if($unit->is_active)<div class="collapse unit-editor" id="new-subunit"><h3 class="h6 fw-bold">Tambah Subunit Kerja</h3><form class="row g-2 align-items-end" method="POST" action="{{ route('admin.units.department',$unit) }}">@csrf<input type="hidden" name="is_active" value="1"><div class="col-md-3"><label class="form-label small">Kode Subunit<input class="form-control" name="code" maxlength="40" pattern="[A-Z0-9_-]+" required></label></div><div class="col-md-6"><label class="form-label small">Nama Subunit<input class="form-control" name="name" maxlength="150" required></label></div><div class="col-md-3"><button class="btn btn-primary"><i class="bi bi-plus-lg me-2"></i>Tambah</button></div></form></div>@endif
</section>@endforeach
</div></div>
@endsection
@push('scripts')
@if($errors->any())
<script>document.querySelectorAll('.unit-detail .collapse').forEach(panel => panel.classList.add('show'));</script>
@endif
@endpush
