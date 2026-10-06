@extends('layouts.app')

@section('content')
<div class="hero-bg text-center">
    <div class="container">
        <h1 class="display-5 fw-bold mb-3">Selamat Datang, {{ Auth::user()->name }}</h1>
        <p class="lead mb-0">Platform Penilaian Perilaku Pegawai DISKOMINFOSTANDI Kota Bekasi</p>
        <span class="badge bg-light text-primary mt-3 px-3 py-2 fs-6 rounded-pill shadow-sm">
            {{ optional(Auth::user()->role)->name }} 
            {{ Auth::user()->department ? '- ' . Auth::user()->department->name : '' }}
        </span>
    </div>
</div>

<div class="row mb-5">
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
                                            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-3 shadow-sm" style="width: 40px; height: 40px;">
                                                {{ substr($target->name, 0, 1) }}
                                            </div>
                                            <span class="fw-semibold">{{ $target->name }}</span>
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
