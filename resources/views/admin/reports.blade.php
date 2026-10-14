@extends('layouts.app')
@section('page-title', 'Laporan Penilaian')

@section('content')
@include('admin.partials.report-filters')
<h3 id="assessment-reports" class="h3 fw-bold mb-4" style="scroll-margin-top: 84px">Laporan Penilaian Individual</h3>
<div class="card shadow-sm border-0">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle admin-data-table">
                <thead class="bg-light">
                    <tr>
                        <th class="ps-3 border-0">Tanggal</th>
                        <th class="border-0">Penilai (Evaluator)</th>
                        <th class="border-0">Dinilai (Evaluatee)</th>
                        <th class="border-0 text-center">Rata-rata ({{ $version->scale_min }}–{{ $version->scale_max }})</th>
                        <th class="border-0 text-center">Pendapat Penilai: Naik Jabatan</th>
                        <th class="border-0 text-center pe-3">Detail Aspek</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($assessments as $assessment)
                        @php
                            $valid = $assessment->details->pluck('aspect_id')->sort()->values()->all() === $aspects->pluck('id')->sort()->values()->all() && $assessment->details->every(fn($d)=>$d->score >= $version->scale_min && $d->score <= $version->scale_max);
                            $average = $valid ? $assessment->details->avg('score') : null;
                        @endphp
                        <tr>
                            <td class="ps-3"><span class="text-muted small">{{ $assessment->created_at->format('d M Y') }}</span></td>
                            <td><div class="fw-semibold">{{ $assessment->evaluator_name ?? $assessment->evaluator->name }}</div></td>
                            <td><div class="fw-bold text-primary">{{ $assessment->evaluatee_name ?? $assessment->evaluatee->name }}</div></td>
                            <td class="text-center">
                                @if(!$valid)<small class="d-block text-danger">Laporan tidak valid</small>@endif
                                <div class="badge bg-{{ $average >= $version->high_boundary ? 'success' : ($average >= $version->low_boundary ? 'warning' : 'danger') }} fs-6">
                                    {{ $average === null ? '-' : number_format($average,2,',','.') }}
                                </div>
                            </td>
                            <td class="text-center">
                                @if($assessment->recommendation_status)
                                    <span class="badge bg-success rounded-pill"><i class="bi bi-hand-thumbs-up-fill me-1"></i> Ya</span>
                                @else
                                    <span class="badge bg-danger rounded-pill"><i class="bi bi-hand-thumbs-down-fill me-1"></i> Tidak</span>
                                @endif
                            </td>
                            <td class="text-center pe-3">
                                <button class="btn btn-sm btn-outline-secondary rounded-circle shadow-sm" type="button" data-bs-toggle="collapse" data-bs-target="#detail-{{ $assessment->id }}">
                                    <i class="bi bi-chevron-down"></i>
                                </button>
                            </td>
                        </tr>
                        <tr class="collapse bg-light" id="detail-{{ $assessment->id }}">
                            <td colspan="6" class="p-4 rounded border-bottom">
                                <strong class="d-block mb-3 text-secondary">Rincian Nilai Skala ({{ $version->scale_min }}–{{ $version->scale_max }}):</strong>
                                <div class="row">
                                    @foreach($assessment->details as $detail)
                                        <div class="col-md-4 col-sm-6 mb-2">
                                            <div class="d-flex justify-content-between border-bottom pb-1">
                                                <span class="text-muted">{{ $detail->aspect->name }}</span>
                                                <span class="fw-bold">{{ $detail->score }}</span>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="bi bi-folder-x fs-1 d-block mb-3"></i>
                                Belum ada data penilaian perilaku yang masuk.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
