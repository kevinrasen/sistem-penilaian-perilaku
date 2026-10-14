@extends('layouts.app')
@section('page-title', 'Rekap Nilai Pegawai')

@section('content')
@include('admin.partials.report-filters')
<div class="d-flex flex-wrap gap-2 mb-4">
<a class="btn btn-outline-success" href="{{ route('admin.summary.export', ['format' => 'csv', 'period' => $selectedPeriod?->id, 'department' => request('department'), 'unit' => request('unit'), 'employee' => request('employee')]) }}"><i class="bi bi-file-earmark-spreadsheet me-2"></i>Ekspor CSV (Excel)</a>
<a class="btn btn-outline-secondary" target="_blank" rel="noopener" href="{{ route('admin.summary.export', ['format' => 'print', 'period' => $selectedPeriod?->id, 'department' => request('department'), 'unit' => request('unit'), 'employee' => request('employee')]) }}"><i class="bi bi-printer me-2"></i>Cetak / PDF</a>
</div>
<section id="assessment-summary" class="mb-5" aria-labelledby="summary-heading">
    <h3 id="summary-heading" class="h3 fw-bold">Rekap Nilai Pegawai</h3>
    <p class="small text-muted mb-1">Batas laporan rendah sementara: &lt; {{ number_format($threshold, 1, ',', '.') }} (skala {{ $version->scale_min }}–{{ $version->scale_max }}).</p>
    <p class="text-muted small mb-3">Perhitungan sementara: rata-rata {{ $aspects->count() }} aspek dari seluruh penilai dengan bobot sama. Rumus dan aturan rekomendasi menunggu konfirmasi instansi.</p>
    <div class="table-responsive">
        <table class="table table-hover align-middle admin-data-table">
            <thead class="table-light">
                <tr>
                    <th>Pegawai</th>
                    <th class="text-center">Jumlah Penilai</th>
                    <th class="text-center">Rata-rata ({{ $version->scale_min }}–{{ $version->scale_max }})</th>
                    <th class="text-center">{{ $version->conversion_multiplier ? 'Nilai Sementara / 100' : 'Konversi Belum Ditetapkan' }}</th>
                    <th class="text-center">Laporan di Bawah Batas</th>
                    <th class="text-center">Pendapat Penilai</th>
                    <th class="text-center">Rincian</th>
                </tr>
            </thead>
            <tbody>
                @forelse($summaries as $summary)
                    <tr id="employee-row-{{ $summary['employee']->id }}" tabindex="-1" @class(['employee-selected' => $selectedEmployee === $summary['employee']->id])>
                        <td>
                            @if(auth()->user()->canViewProfile($summary['employee']))<a class="fw-semibold text-decoration-none" href="{{ route('profile.show', $summary['employee']) }}">{{ $summary['employee']->name }}</a>@else<span class="fw-semibold">{{ $summary['employee']->name }}</span>@endif
                            @if($summary['excluded_count'] > 0)
                                <small class="d-block text-danger">{{ $summary['excluded_count'] }} laporan tidak memenuhi kelengkapan atau rentang skor.</small>
                            @endif
                        </td>
                        <td class="text-center">{{ $summary['evaluator_count'] }}</td>
                        <td class="text-center">{{ $summary['average_score'] === null ? '-' : number_format($summary['average_score'], 2, ',', '.') }}</td>
                        <td class="text-center fw-bold">{{ $summary['final_score'] === null ? '-' : number_format($summary['final_score'], 2, ',', '.') }}</td>
                        <td class="text-center small text-nowrap" data-employee-low-count="{{ $summary['employee']->id }}">
                            {{ collect($summary['report_scores'])->filter(fn ($score) => $score < $threshold)->count() }} / {{ $summary['evaluator_count'] }} ({{ $summary['evaluator_count'] > 0 ? number_format(collect($summary['report_scores'])->filter(fn ($score) => $score < $threshold)->count() / $summary['evaluator_count'] * 100, 1, ',', '.') : 0 }}%)
                        </td>
                        <td class="text-center small">Ya: {{ $summary['recommendation_yes'] }} / Tidak: {{ $summary['recommendation_no'] }}</td>
                        <td class="text-center">
                            <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#summary-{{ $summary['employee']->id }}" aria-expanded="false" aria-controls="summary-{{ $summary['employee']->id }}" title="Rata-rata per aspek" aria-label="Rata-rata per aspek untuk {{ $summary['employee']->name }}">
                                <i class="bi bi-chevron-down"></i>
                            </button>
                        </td>
                    </tr>
                    <tr class="collapse bg-light" id="summary-{{ $summary['employee']->id }}">
                        <td colspan="7" class="p-3">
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
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">Belum ada hasil penilaian.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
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
