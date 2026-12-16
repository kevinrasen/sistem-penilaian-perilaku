<section class="employee-report-list mt-4" aria-labelledby="{{ $reportHeadingId }}">
<h3 id="{{ $reportHeadingId }}" class="h6 fw-bold">Laporan penilai untuk {{ $reportEmployeeName }}</h3>
<p class="small text-muted">Kategori sementara: rendah &lt; {{ $version->low_boundary }}, menengah &lt; {{ $version->high_boundary }}, tinggi &ge; {{ $version->high_boundary }}. Menunggu ketentuan instansi.</p>
        <div class="table-responsive" role="region" aria-labelledby="{{ $reportHeadingId }}" tabindex="0">
            <table class="table table-hover align-middle reports-table" aria-labelledby="{{ $reportHeadingId }}">
                <thead class="bg-light">
                    <tr>
                        <th scope="col" class="report-identity-cell">Penilai</th>
                        <th scope="col">Tanggal (WIB)</th>
                        <th scope="col" class="report-number">Rata-rata ({{ $version->scale_min }}–{{ $version->scale_max }})</th>
                        <th scope="col" class="text-center">Pendapat penilai: naik jabatan</th>
                        <th scope="col" class="text-center">Detail aspek</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($assessments as $assessment)
                        @php
                            $valid = $aspects->isNotEmpty() && $assessment->details->pluck('aspect_id')->sort()->values()->all() === $aspects->pluck('id')->sort()->values()->all() && $assessment->details->every(fn($d)=>$d->score >= $version->scale_min && $d->score <= $version->scale_max);
                            $average = $valid ? $assessment->details->avg('score') : null;
                        @endphp
                        <tr>
                            <th scope="row" class="report-identity-cell"><span class="fw-semibold">{{ $assessment->evaluator_name ?? $assessment->evaluator->name }}</span></th>
                            <td><span class="text-muted small">{{ $assessment->created_at->timezone('Asia/Jakarta')->translatedFormat('d M Y') }}</span></td>
                            <td class="report-number">
                                @if(!$valid)<span class="report-invalid">Laporan tidak valid</span>
                                @else
                                <div class="report-score"><strong>{{ number_format($average,2,',','.') }}</strong>
                                <span class="badge bg-{{ $average >= $version->high_boundary ? 'success' : ($average >= $version->low_boundary ? 'warning' : 'danger') }}">{{ $average >= $version->high_boundary ? 'Tinggi' : ($average >= $version->low_boundary ? 'Menengah' : 'Rendah') }}</span></div>
                                @endif
                            </td>
                            <td class="text-center">
                                @if($assessment->recommendation_status)
                                    <span class="badge bg-success"><i class="bi bi-hand-thumbs-up-fill me-1" aria-hidden="true"></i> Ya</span>
                                @else
                                    <span class="badge bg-danger"><i class="bi bi-hand-thumbs-down-fill me-1" aria-hidden="true"></i> Tidak</span>
                                @endif
                            </td>
                            <td class="text-center pe-3">
                                <button class="btn btn-outline-secondary icon-button" type="button" data-bs-toggle="collapse" data-bs-target="#detail-{{ $assessment->id }}" aria-expanded="false" aria-controls="detail-{{ $assessment->id }}" title="Detail aspek" aria-label="Detail aspek laporan {{ $assessment->id }}">
                                    <i class="bi bi-chevron-down" aria-hidden="true"></i>
                                </button>
                            </td>
                        </tr>
                        <tr class="collapse bg-light" id="detail-{{ $assessment->id }}">
                            <td colspan="5" class="p-4 border-bottom">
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
                            <td colspan="5" class="text-center py-5 text-muted">
                                <i class="bi bi-folder-x fs-1 d-block mb-3"></i>
                                Belum ada data penilaian perilaku yang masuk.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
</section>
