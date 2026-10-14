@extends('layouts.app')
@section('page-title','Draft Periode')
@section('content')
<div class="profile-content"><h1 class="h3 fw-bold mb-4">{{ $period->exists?'Ubah Draft Periode':'Tambah Periode' }}</h1><x-form-errors />
<form method="POST" action="{{ $period->exists?route('admin.periods.update',$period):route('admin.periods.store') }}">@csrf @if($period->exists) @method('PUT') @endif
<label class="form-label d-block mb-3">Nama Periode<input class="form-control" name="name" required maxlength="120" value="{{ old('name',$period->name) }}"></label>
<div class="row g-3 mb-4"><div class="col-md-6"><label for="work_unit_id" class="form-label">OPD</label><select class="form-select" id="work_unit_id" name="work_unit_id" required>@foreach($units as $unit)<option value="{{ $unit->id }}" @selected(old('work_unit_id',$period->work_unit_id)==$unit->id)>{{ $unit->name }}</option>@endforeach</select></div>
<div class="col-md-6"><label for="instrument_version_id" class="form-label">Versi Instrumen</label><select class="form-select" id="instrument_version_id" name="instrument_version_id" required>@foreach($versions as $version)<option value="{{ $version->id }}" data-unit="{{ $version->instrument->work_unit_id ?? '' }}" @selected(old('instrument_version_id',$period->instrument_version_id)==$version->id)>{{ $version->title }} &middot; v{{ $version->number }} &middot; {{ $version->scale_min }}-{{ $version->scale_max }}</option>@endforeach</select></div>
@foreach(['starts_on'=>'Tanggal Mulai (WIB)','ends_on'=>'Tanggal Selesai (WIB)'] as $field=>$label)<div class="col-sm-6"><label for="{{ $field }}" class="form-label">{{ $label }}</label><input id="{{ $field }}" name="{{ $field }}" class="form-control" type="date" required value="{{ old($field,$period->$field?->format('Y-m-d')) }}"></div>@endforeach</div>
<fieldset class="border-top pt-3 mb-4"><legend class="h5 fw-bold">Peserta Penilaian</legend><label class="form-check mb-3"><input id="select-all" class="form-check-input" type="checkbox">Pilih Semua Pegawai OPD</label>
@foreach($employees->groupBy(fn($u)=>$u->work_unit_id.'-'.$u->department_id) as $members)<div class="participant-group mb-3" data-unit="{{ $members->first()->work_unit_id }}"><h2 class="h6 text-muted">{{ $members->first()->department?->name ?? 'Pimpinan OPD' }}</h2><div class="row g-2">@foreach($members as $employee)<div class="col-md-6"><label class="form-check"><input class="form-check-input participant-check" type="checkbox" name="participants[]" value="{{ $employee->id }}" @checked(in_array($employee->id,old('participants',$selected)))>{{ $employee->name }}</label></div>@endforeach</div></div>@endforeach
</fieldset><button class="btn btn-primary"><i class="bi bi-check-lg me-2"></i>Simpan Draft</button><a class="btn btn-outline-secondary ms-2" href="{{ route('admin.periods.index') }}">Batal</a></form></div>
@endsection
@push('scripts')
<script>
const unit=document.getElementById('work_unit_id'),versions=document.getElementById('instrument_version_id'),all=document.getElementById('select-all');const boxes=()=>[...document.querySelectorAll('.participant-group:not([hidden]) input')];
const update=()=>{document.querySelectorAll('.participant-group').forEach(group=>{group.hidden=group.dataset.unit!==unit.value;if(group.hidden)group.querySelectorAll('input').forEach(input=>input.checked=false);});[...versions.options].forEach(option=>option.hidden=option.dataset.unit!==''&&option.dataset.unit!==unit.value);if(versions.selectedOptions[0]?.hidden)versions.value=[...versions.options].find(option=>!option.hidden)?.value??'';selection();};
const selection=()=>{const visible=boxes(),count=visible.filter(b=>b.checked).length;all.checked=visible.length>0&&count===visible.length;all.indeterminate=count>0&&count<visible.length;};
unit.addEventListener('change',update);all.addEventListener('change',()=>{boxes().forEach(b=>b.checked=all.checked);selection();});document.querySelectorAll('.participant-check').forEach(b=>b.addEventListener('change',selection));update();
</script>
@endpush
