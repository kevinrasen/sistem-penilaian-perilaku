@extends('layouts.app')
@section('page-title', 'Ubah Periode')
@section('content')
<div class="profile-content">
    <h1 class="h3 fw-bold mb-3">Ubah Periode Penilaian</h1>
    <p class="text-muted">{{ $period->workUnit->name }} &middot; {{ $period->status_label }}</p>
    <x-form-errors />
    <div class="alert alert-info">Periode sudah pernah dibuka. OPD, instrumen, dan peserta dikunci untuk menjaga riwayat penilaian. Perubahan jadwal tidak mengubah status periode.</div>
    <form method="POST" action="{{ route('admin.periods.update', $period) }}">
        @csrf @method('PUT')
        <label class="form-label d-block mb-3">Nama Periode<input class="form-control" name="name" required maxlength="120" value="{{ old('name', $period->name) }}"></label>
        <div class="row g-3 mb-4">
            @foreach(['starts_on' => 'Tanggal Mulai (WIB)', 'ends_on' => 'Tanggal Selesai (WIB)'] as $field => $label)
            <div class="col-sm-6"><label class="form-label" for="{{ $field }}">{{ $label }}</label><input class="form-control" id="{{ $field }}" name="{{ $field }}" type="date" required value="{{ old($field, $period->$field->format('Y-m-d')) }}"></div>
            @endforeach
        </div>
        <dl class="row border-top pt-3"><dt class="col-sm-3">Instrumen</dt><dd class="col-sm-9">{{ $period->version->title }} &middot; v{{ $period->version->number }}</dd><dt class="col-sm-3">Peserta</dt><dd class="col-sm-9">{{ $period->participants()->count() }} pegawai</dd></dl>
        <button class="btn btn-primary"><i class="bi bi-check-lg me-2"></i>Simpan Perubahan</button>
        <a class="btn btn-outline-secondary ms-2" href="{{ route('admin.periods.index') }}">Batal</a>
    </form>
</div>
@endsection
