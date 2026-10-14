@extends('layouts.app')
@section('page-title', 'Penilaian Pegawai')

@section('content')
@include('assessment.period-status')
<div class="row mb-5" id="employee-list">
    <div class="col-12">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white border-bottom-0 pt-4 pb-0">
                <h4 class="fw-bold text-primary mb-0"><i class="bi bi-people-fill me-2"></i>Daftar Pegawai yang Dapat Dinilai</h4>
                <p class="text-muted small mt-1">Anda dapat memberikan penilaian terhadap sesama pegawai, atasan, atau bawahan sesuai kebijakan jenjang jabatan.</p>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Nama Pegawai</th>
                                <th>Jabatan / Tingkat</th>
                                <th>Bidang</th>
                                <th class="text-center">Aksi Penilaian</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($evaluableUsers as $target)
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <x-avatar :user="$target" :size="40" class="me-3" />
                                            <a class="fw-semibold text-decoration-none" href="{{ route('profile.show', $target) }}">{{ $target->name }}</a>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge bg-secondary">{{ optional($target->role)->name }}</span>
                                    </td>
                                    <td>
                                        <span class="text-muted">{{ optional($target->department)->name ?? 'Semua Bidang' }}</span>
                                    </td>
                                    <td class="text-center">
                                        @if(in_array($target->id, $myAssessments))
                                            <button class="btn btn-success btn-sm disabled rounded-pill">
                                                <i class="bi bi-check-circle me-1"></i> Selesai Dinilai
                                            </button>
                                        @else
                                            <a href="{{ route('assessment.create', $target->id) }}" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-semibold shadow-sm">
                                                <i class="bi bi-pencil-square me-1"></i> Beri Penilaian
                                            </a>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center py-4 text-muted">
                                        <i class="bi bi-inbox fs-1 d-block mb-3"></i>
                                        Tidak ada pegawai yang berhak Anda nilai pada saat ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
