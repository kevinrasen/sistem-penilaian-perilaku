@extends('layouts.app')
@section('page-title','Impor Data Pegawai')
@section('content')
<div class="d-flex flex-wrap justify-content-between gap-3 mb-4"><h1 class="h3 fw-bold mb-0">Impor Data Pegawai</h1><a class="btn btn-outline-success" href="{{ route('admin.employees.template') }}"><i class="bi bi-download me-2"></i>Template Excel</a></div><x-form-errors />
<form method="POST" enctype="multipart/form-data" action="{{ route('admin.employees.preview') }}" class="row g-3 align-items-end mb-4">@csrf
<div class="col-md-4"><label for="unit" class="form-label">OPD Tujuan</label><select id="unit" name="unit" class="form-select" required>@foreach($units as $unit)<option value="{{ $unit->id }}" @selected(old('unit', $preview['unit'] ?? null) == $unit->id)>{{ $unit->name }}</option>@endforeach</select></div>
<div class="col-md-3"><label for="mode" class="form-label">Mode Impor</label><select id="mode" name="mode" class="form-select"><option value="create" @selected(old('mode', $preview['mode'] ?? 'create') === 'create')>Tambah Pegawai Baru</option><option value="update" @selected(old('mode', $preview['mode'] ?? 'create') === 'update')>Perbarui Pegawai</option></select></div><div class="col-md-5"><label for="file" class="form-label">File Excel</label><input id="file" name="file" class="form-control" type="file" accept=".xlsx" required></div><div class="col-12"><span class="small text-muted">Satu sheet .xlsx, maksimal 2 MB dan 500 baris. Sel NIP harus berformat teks. Akun baru nonaktif sampai password awal ditetapkan admin melalui Data Pegawai.</span></div><div class="col-12"><button class="btn btn-primary"><i class="bi bi-eye me-2"></i>Pratinjau</button></div></form>
@if($preview)
<section aria-labelledby="preview-context" class="border-top pt-3 mb-3">
    <h2 id="preview-context" class="h5 fw-bold">Konteks Pratinjau</h2>
    <dl class="row mb-2"><dt class="col-sm-3">OPD Tujuan</dt><dd class="col-sm-9">{{ $previewUnit?->name ?? 'OPD tidak tersedia' }}</dd><dt class="col-sm-3">Mode Impor</dt><dd class="col-sm-9">{{ $preview['mode'] === 'update' ? 'Perbarui Pegawai' : 'Tambah Pegawai Baru' }}</dd></dl>
    @if($previewExpired)
        <p class="alert alert-warning" role="status">Pratinjau sudah kedaluwarsa. Unggah ulang file untuk membuat pratinjau baru.</p>
    @else
        <p class="small text-muted">Berlaku sampai {{ \Carbon\Carbon::createFromTimestamp($preview['expires'])->timezone('Asia/Jakarta')->translatedFormat('d M Y H:i') }} WIB. Perubahan OPD, mode, atau file perlu dipratinjau ulang sebelum dikonfirmasi.</p>
    @endif
</section>
<section class="border-top pt-4"><h2 class="h5 fw-bold">Pratinjau {{ count($preview['rows']) }} Baris</h2><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Baris</th><th>Pegawai</th><th>NIP</th><th>Email</th><th>Validasi</th></tr></thead><tbody>@foreach($preview['rows'] as $row)<tr><td>{{ $row['row'] }}</td><td>{{ $row['data']['nama'] }}</td><td>{{ $row['data']['nip'] }}</td><td>{{ $row['data']['email'] }}</td><td>@if($row['errors'])<ul class="small text-danger mb-0">@foreach($row['errors'] as $error)<li>{{ $error }}</li>@endforeach</ul>@else<span class="text-success">Valid{{ $row['id'] ? '' : ' / akun baru nonaktif' }}</span>@endif</td></tr>@endforeach</tbody></table></div>
@unless($previewExpired)<form method="POST" action="{{ route('admin.employees.confirm') }}">@csrf<input type="hidden" name="token" value="{{ $preview['token'] }}"><button class="btn btn-success" @disabled(!$preview['valid'])><i class="bi bi-check-lg me-2"></i>Konfirmasi Impor</button></form>@endunless</section>
@endif
@endsection
