@extends('layouts.app')

@section('content')
<div class="row align-items-center mb-4">
    <div class="col-md-6">
        <h2 class="fw-bold mb-0 text-primary"><i class="bi bi-speedometer2 me-2"></i>Dashboard Rekapitulasi (Admin)</h2>
        <p class="text-muted">Total Laporan: {{ $assessments->count() }} Penilaian</p>
    </div>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="bg-light">
                    <tr>
                        <th class="ps-3 border-0">Tanggal</th>
                        <th class="border-0">Penilai (Evaluator)</th>
                        <th class="border-0">Dinilai (Evaluatee)</th>
                        <th class="border-0 text-center">Total Skor</th>
                        <th class="border-0 text-center">Rekomendasi Naik Jabatan</th>
                        <th class="border-0 text-center pe-3">Detail Aspek</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($assessments as $assessment)
                        @php
                            $totalScore = $assessment->details->sum('score');
                            $maxScore = $assessment->details->count() * 10;
                            $percentage = $maxScore > 0 ? round(($totalScore / $maxScore) * 100) : 0;
                        @endphp
                        <tr>
                            <td class="ps-3"><span class="text-muted small">{{ $assessment->created_at->format('d M Y') }}</span></td>
                            <td><div class="fw-semibold">{{ $assessment->evaluator->name }}</div></td>
                            <td><div class="fw-bold text-primary">{{ $assessment->evaluatee->name }}</div></td>
                            <td class="text-center">
                                <div class="badge bg-{{ $percentage >= 70 ? 'success' : ($percentage >= 50 ? 'warning' : 'danger') }} fs-6">
                                    {{ $totalScore }} / {{ $maxScore }}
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
                                <strong class="d-block mb-3 text-secondary">Rincian Nilai Skala (1-10):</strong>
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
