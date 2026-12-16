@extends('layouts.app')
@section('page-title',$employee->exists ? 'Ubah Pegawai' : 'Tambah Pegawai')
@section('content')
<div class="profile-content"><h1 class="h3 fw-bold mb-4">{{ $employee->exists ? 'Ubah Pegawai' : 'Tambah Pegawai' }}</h1><x-form-errors />
<form method="POST" enctype="multipart/form-data" action="{{ $employee->exists ? route('admin.employees.update',$employee) : route('admin.employees.store') }}">@csrf @if($employee->exists) @method('PUT') @endif
<x-identity-photo-editor :src="$employee->photo_path ? route('profile.photo', $employee) : null" label="Foto Pegawai" :name="$employee->name" />
@if(str_starts_with($employee->nip ?? '', '00000000'))<p class="small text-muted">NIP akun ini adalah data dummy untuk demonstrasi. Ganti dengan NIP resmi saat tersedia.</p>@endif
<div class="row g-3 mb-4">
@foreach(['name'=>'Nama Pegawai','nip'=>'NIP (opsional)','email'=>'Email Login'] as $field=>$label)<div class="col-md-6"><label for="{{ $field }}" class="form-label">{{ $label }}</label><input id="{{ $field }}" name="{{ $field }}" class="form-control" type="{{ $field==='email'?'email':'text' }}" value="{{ old($field,$employee->$field) }}" @required($field!=='nip') maxlength="{{ $field==='nip'?40:($field==='email'?255:150) }}"></div>@endforeach
<div class="col-md-6"><label for="role_id" class="form-label">Jabatan / Peran</label><select id="role_id" name="role_id" class="form-select" required>@foreach($roles as $role)<option value="{{ $role->id }}" data-code="{{ $role->code }}" @selected(old('role_id',$employee->role_id ?? $roles->firstWhere('code','staff')?->id)==$role->id)>{{ $role->name }}</option>@endforeach</select></div>
<div class="col-md-6"><label for="work_unit_id" class="form-label">Unit Kerja / OPD</label><select id="work_unit_id" name="work_unit_id" class="form-select">@if(auth()->user()->isSuperAdmin())<option value="">Tidak ditetapkan (BKPSDM)</option>@endif @foreach($units as $unit)<option value="{{ $unit->id }}" @selected(old('work_unit_id',$employee->work_unit_id)==$unit->id)>{{ $unit->name }}</option>@endforeach</select></div>
<div class="col-md-6"><label for="department_id" class="form-label">Subunit / Bidang</label><select id="department_id" name="department_id" class="form-select"><option value="">Tidak ditetapkan</option>@foreach($departments as $department)<option value="{{ $department->id }}" data-unit="{{ $department->work_unit_id }}" @selected(old('department_id',$employee->department_id)==$department->id)>{{ $department->name }}</option>@endforeach</select></div>
<div class="col-md-6"><label for="password" class="form-label">{{ $employee->exists ? 'Password Baru (opsional)' : 'Password Awal' }}</label><input id="password" name="password" type="password" class="form-control" autocomplete="new-password" minlength="8" maxlength="128" @required(!$employee->exists)></div>
<div class="col-md-6"><label for="password_confirmation" class="form-label">Konfirmasi Password</label><input id="password_confirmation" name="password_confirmation" type="password" class="form-control" autocomplete="new-password" @required(!$employee->exists)></div>
<div class="col-12"><input type="hidden" name="is_active" value="0"><div class="form-check form-switch"><input id="is_active" name="is_active" role="switch" type="checkbox" class="form-check-input" value="1" @checked(old('is_active',$employee->is_active))><label for="is_active" class="form-check-label">Akun Aktif</label></div></div>
</div><button class="btn btn-primary"><i class="bi bi-check-lg me-2"></i>Simpan Pegawai</button><a class="btn btn-outline-secondary ms-2" href="{{ route('admin.employees.index') }}">Batal</a></form></div>
@endsection
@push('scripts')
<script>
const unitInput=document.getElementById('work_unit_id'),deptInput=document.getElementById('department_id'),roleInput=document.getElementById('role_id');
const sync=()=>{const code=roleInput.selectedOptions[0].dataset.code;unitInput.required=code!=='super_admin';deptInput.required=['kabid','staff'].includes(code);[...deptInput.options].forEach(option=>option.hidden=option.value!==''&&option.dataset.unit!==unitInput.value);if(deptInput.selectedOptions[0]?.hidden)deptInput.value='';};unitInput.addEventListener('change',sync);roleInput.addEventListener('change',sync);sync();
</script>
@endpush
