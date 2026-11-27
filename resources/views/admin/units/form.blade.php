@extends('layouts.app')
@section('page-title', 'Perangkat Daerah')
@section('content')
<div class="profile-content"><h1 class="h3 fw-bold mb-4">{{ $unit->exists ? 'Ubah Perangkat Daerah' : 'Tambah Perangkat Daerah' }}</h1><x-form-errors />
<form method="POST" enctype="multipart/form-data" action="{{ $unit->exists ? route('admin.units.update',$unit) : route('admin.units.store') }}">@csrf @if($unit->exists) @method('PUT') @endif
<x-identity-photo-editor :src="$unit->logo_path ? route('organization.logo', $unit) : null" label="Foto / Logo OPD" :name="$unit->name" />
<div class="mb-3"><label for="code" class="form-label">Kode OPD</label><input id="code" name="code" class="form-control" maxlength="40" pattern="[A-Z0-9_-]+" required value="{{ old('code',$unit->code) }}"></div>
<div class="mb-3"><label for="institution_code" class="form-label">Kode Instansi (opsional)</label><input id="institution_code" name="institution_code" class="form-control" maxlength="40" pattern="[A-Z0-9._-]+" value="{{ old('institution_code',$unit->institution_code) }}"><div class="form-text">Kode instansi terpisah dari kode OPD untuk impor pegawai. Awalan DEMO- menandakan data dummy.</div></div>
<div class="mb-3"><label for="name" class="form-label">Nama Unit Kerja</label><input id="name" name="name" class="form-control" required maxlength="150" value="{{ old('name',$unit->name) }}"></div>
<input type="hidden" name="is_active" value="0"><div class="form-check form-switch mb-4"><input id="is_active" name="is_active" class="form-check-input" type="checkbox" role="switch" value="1" @checked(old('is_active',$unit->is_active))><label for="is_active" class="form-check-label">OPD Aktif</label></div>
<button class="btn btn-primary"><i class="bi bi-check-lg me-2"></i>Simpan</button><a class="btn btn-outline-secondary ms-2" href="{{ route('admin.units.index') }}">Batal</a></form></div>
@endsection
