@extends('layouts.app')
@section('page-title', 'Riwayat Penilaian')
@section('content')
<h1 class="h3 fw-bold mb-4">Riwayat Penilaian</h1>
<form class="d-flex flex-wrap align-items-end gap-2 mb-4" method="GET"><div style="max-width: 100%"><label class="form-label" for="employee">Pegawai</label><select id="employee" name="employee" class="form-select" required><option value="">Pilih Pegawai</option>@foreach($employees as $employee)<option value="{{ $employee->id }}" @selected($selectedEmployee?->id === $employee->id)>{{ $employee->name }}{{ $employee->is_active ? '' : ' (Nonaktif)' }}</option>@endforeach</select></div><button class="btn btn-outline-secondary"><i class="bi bi-search me-2"></i>Tampilkan</button></form>
@if($history->isNotEmpty())
<h2 class="h5 fw-bold">{{ $selectedEmployee->name }}</h2>
<p class="small text-muted">Nilai sementara dengan bobot aspek sama. Perubahan jumlah dan komposisi penilai perlu dipertimbangkan saat membandingkan periode.</p>
<div class="bubble-chart-container mb-4"><canvas id="history-chart" role="img" aria-label="Perkembangan nilai sementara antarperiode. Rincian tersedia pada tabel berikut."></canvas></div>
<div class="table-responsive"><table class="table align-middle" style="min-width: 720px"><thead><tr><th>Periode</th><th>Nama Saat Penilaian</th><th>Penilai Valid</th><th>Nilai / 100</th><th>Perubahan</th><th>Rincian Aspek</th></tr></thead><tbody>
@php $previous = null; @endphp
@foreach($history as $row)
@php $score = $row['summary']['final_score']; @endphp
<tr><td>{{ $row['period']->name }}<div class="small text-muted">{{ $row['period']->status_label }}</div></td><td>{{ $row['summary']['employee']->name }}</td><td>{{ $row['summary']['evaluator_count'] }}</td><td class="fw-bold">{{ $score === null ? '-' : number_format($score, 2, ',', '.') }}</td><td>{{ $previous === null || $score === null ? '-' : sprintf('%+.2f', $score - $previous) }}</td><td><a class="btn btn-outline-secondary icon-button" href="{{ route('admin.summary', ['period' => $row['period']->id, 'employee' => $selectedEmployee->id]) }}" title="Rekap per aspek" aria-label="Rekap per aspek"><i class="bi bi-table"></i></a></td></tr>
@php $previous = $score; @endphp
@endforeach
</tbody></table></div>
@else<p class="text-muted py-4">{{ $selectedEmployee ? 'Pegawai ini belum memiliki riwayat penilaian.' : 'Belum ada pegawai yang dipilih.' }}</p>@endif
@endsection
@push('scripts')
<script id="history-chart-data" type="application/json">{!! Illuminate\Support\Js::encode($history->map(fn ($row) => ['label' => $row['period']->name, 'score' => $row['summary']['final_score']])) !!}</script>
@vite('resources/js/admin-dashboard.js')
@endpush
