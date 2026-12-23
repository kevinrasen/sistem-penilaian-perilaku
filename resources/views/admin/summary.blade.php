@extends('layouts.app')
@section('page-title', 'Laporan Penilaian')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/reports.css') }}?v={{ filemtime(public_path('css/reports.css')) }}">
@endpush

@section('content')
@php($reportsByEmployee = $assessments->groupBy('evaluatee_id'))
<div class="reports-page">
<header class="reports-heading">
    <div><h1 class="h3 fw-bold mb-2">Laporan Penilaian</h1><p class="text-muted mb-0">Ringkasan nilai dan laporan penilai per pegawai dalam periode terpilih.</p></div>
    <div class="reports-toolbar">
        <a class="btn btn-outline-secondary" target="_blank" rel="noopener" href="{{ route('admin.summary.export', ['format' => 'print', 'period' => $selectedPeriod?->id, 'department' => request('department'), 'unit' => request('unit'), 'employee' => request('employee')]) }}"><i class="bi bi-printer me-2" aria-hidden="true"></i>Cetak / Simpan PDF</a>
        <a class="btn btn-outline-primary" href="{{ route('admin.summary.export', ['format' => 'csv', 'period' => $selectedPeriod?->id, 'department' => request('department'), 'unit' => request('unit'), 'employee' => request('employee')]) }}"><i class="bi bi-download me-2" aria-hidden="true"></i>Unduh CSV</a>
        <a class="btn btn-primary" href="{{ route('admin.summary.export', ['format' => 'xlsx', 'period' => $selectedPeriod?->id, 'department' => request('department'), 'unit' => request('unit'), 'employee' => request('employee')]) }}"><i class="bi bi-file-earmark-spreadsheet me-2" aria-hidden="true"></i>Unduh Excel</a>
    </div>
</header>
<div class="reports-workspace">
<div class="reports-filter-area">
@include('admin.partials.report-filters')
@if($selectedPeriod)
@php($reportDone = $progressTasks->where('completed', true)->count())
@php($reportTotal = $progressTasks->count())
@php($reportDaysLeft = $selectedPeriod->status === 'open' ? max(0, (int) now('Asia/Jakarta')->startOfDay()->diffInDays($selectedPeriod->ends_on->copy()->startOfDay(), false)) : null)
{{-- Konteks progres agar hasil yang masih berjalan tidak dibaca sebagai hasil akhir; tautan hanya untuk yang boleh membuka Monitoring. --}}
<p class="report-progress-line" id="report-progress-line">
    <span>Periode {{ mb_strtolower($selectedPeriod->status_label) }}@if($reportDaysLeft !== null) &middot; sisa {{ $reportDaysLeft }} hari @endif</span>
    @if(! $selectedPeriod->is_legacy && $reportTotal > 0)
    <span>{{ $reportDone }} dari {{ $reportTotal }} laporan masuk ({{ round($reportDone / $reportTotal * 100) }}%)@if(auth()->user()->isMonitor()) &middot; <a href="{{ route('admin.monitoring', array_filter(['unit' => request('unit'), 'period' => $selectedPeriod->id, 'department' => request('department')])) }}">Pantau progres<i class="bi bi-arrow-right ms-1" aria-hidden="true"></i></a>@endif</span>
    @endif
</p>
@endif
<div class="reports-context" aria-label="Konteks laporan">
    <span><strong>{{ $selectedPeriod?->workUnit->name ?? 'Belum ada OPD terpilih' }}</strong> &middot; {{ $selectedPeriod?->name ?? 'Belum ada periode' }}</span>
    <span>{{ $version->title }} &middot; v{{ $version->number }} &middot; Skala {{ $version->scale_min }}&ndash;{{ $version->scale_max }}</span>
    @if(request('department'))<span>Bidang: {{ $departments->firstWhere('id', (int) request('department'))?->name }}</span>@endif
    @if($selectedEmployee)<span><strong>Pegawai: {{ $employees->firstWhere('id', $selectedEmployee)?->name ?? 'Pegawai terpilih' }}</strong></span>@endif
</div>
</div>
<section id="assessment-summary" aria-labelledby="summary-heading">
    <h2 id="summary-heading" class="visually-hidden">Rincian Nilai Pegawai</h2>
    <div class="table-responsive" role="region" aria-labelledby="summary-heading" tabindex="0">
        <table class="table table-hover align-middle reports-table" aria-labelledby="summary-heading">
            <thead class="table-light">
                <tr>
                    <th scope="col" class="report-identity-cell">Pegawai</th>
                    <th scope="col">Laporan</th>
                    <th scope="col" class="report-number">Rata-rata ({{ $version->scale_min }}–{{ $version->scale_max }})</th>
                    <th scope="col" class="report-number">Konversi sementara</th>
                    <th scope="col" class="text-center">Pendapat penilai</th>
                    <th scope="col" class="text-center">Rincian</th>
                </tr>
            </thead>
            <tbody>
                @forelse($summaries as $summary)
                    <tr id="employee-row-{{ $summary['employee']->id }}" tabindex="-1" @class(['employee-selected' => $selectedEmployee === $summary['employee']->id])>
                        <th scope="row" class="report-identity-cell">
                            @if(auth()->user()->canViewProfile($summary['employee']))<a class="fw-semibold text-decoration-none" href="{{ route('profile.show', $summary['employee']) }}">{{ $summary['employee']->name }}</a>@else<span class="fw-semibold">{{ $summary['employee']->name }}</span>@endif
                            <small class="d-block text-muted mt-1">{{ $summary['department_name'] ?? 'Lintas bidang' }}</small>
                            @if($summary['excluded_count'] > 0)
                                <small class="d-block text-danger">{{ $summary['excluded_count'] }} laporan tidak memenuhi kelengkapan atau rentang skor.</small>
                            @endif
                        </th>
                        <td><span class="fw-semibold">{{ $summary['evaluator_count'] }} valid</span><small class="d-block text-muted">{{ $summary['excluded_count'] }} dikecualikan</small></td>
                        <td class="report-number">{{ $summary['average_score'] === null ? '-' : number_format($summary['average_score'], 2, ',', '.') }}</td>
                        <td class="report-number fw-bold">{{ $summary['final_score'] === null ? '-' : number_format($summary['final_score'], 2, ',', '.') }}</td>
                        <td class="text-center small">Ya: {{ $summary['recommendation_yes'] }} / Tidak: {{ $summary['recommendation_no'] }}</td>
                        <td class="text-center">
                            <button class="btn btn-outline-secondary icon-button" type="button" data-bs-toggle="collapse" data-bs-target="#summary-{{ $summary['employee']->id }}" aria-expanded="false" aria-controls="summary-{{ $summary['employee']->id }}" title="Rincian nilai dan laporan penilai" aria-label="Rincian nilai dan laporan penilai untuk {{ $summary['employee']->name }}">
                                <i class="bi bi-chevron-down" aria-hidden="true"></i>
                            </button>
                        </td>
                    </tr>
                    <tr class="collapse bg-light" id="summary-{{ $summary['employee']->id }}">
                        <td colspan="6" class="p-3">
                            <p class="small text-muted" data-employee-low-count="{{ $summary['employee']->id }}">Laporan di bawah batas {{ number_format($threshold, 1, ',', '.') }}: {{ collect($summary['report_scores'])->filter(fn ($score) => $score < $threshold)->count() }} / {{ $summary['evaluator_count'] }} ({{ $summary['evaluator_count'] > 0 ? number_format(collect($summary['report_scores'])->filter(fn ($score) => $score < $threshold)->count() / $summary['evaluator_count'] * 100, 1, ',', '.') : 0 }}%).</p>
                            @include('admin.partials.employee-insight')
                            <div class="row">
                                @foreach($summary['aspects'] as $aspect)
                                    <div class="col-md-4 col-sm-6 mb-2">
                                        <div class="d-flex justify-content-between gap-3 border-bottom pb-1">
                                            <span>{{ $aspect['name'] }}</span>
                                            <span class="text-nowrap">{{ $aspect['average_score'] === null ? '-' : number_format($aspect['average_score'], 2, ',', '.') }} ({{ $version->scale_min }}–{{ $version->scale_max }})</span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            @if(auth()->user()->isMonitor())
                            @include('admin.partials.individual-reports', ['assessments' => $reportsByEmployee->get($summary['employee']->id, collect()), 'reportHeadingId' => 'assessment-reports-'.$summary['employee']->id, 'reportEmployeeName' => $summary['employee']->name])
                            @else
                            <p class="small text-muted mb-0" data-evaluator-identity-hidden>Rincian per penilai tidak ditampilkan untuk menjaga kerahasiaan penilai.</p>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-5">Belum ada hasil penilaian. Pilih periode atau bidang lain untuk memeriksa hasil yang tersedia.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
<footer class="reports-footnote"><span>{{ $summaries->count() }} pegawai dalam rekap</span><details><summary>Dasar perhitungan sementara</summary><p class="small text-muted mt-2 mb-0">Rata-rata {{ $aspects->count() }} aspek dari laporan valid, bobot setiap laporan sama. Batas laporan rendah: &lt; {{ number_format($threshold, 1, ',', '.') }}. Rumus dan aturan rekomendasi menunggu konfirmasi instansi. Konversi mengikuti versi instrumen. Pendapat penilai bukan keputusan kenaikan jabatan.</p></details></footer>
</div>
</div>
@endsection

@push('scripts')
<script>
    const selectedEmployeeRow = document.querySelector('.employee-selected');
    if (selectedEmployeeRow) {
        selectedEmployeeRow.scrollIntoView({ block: 'center' });
        selectedEmployeeRow.focus({ preventScroll: true });
    }
</script>
@endpush
