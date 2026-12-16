@extends('layouts.app')
@section('page-title', 'Riwayat Penilaian')

@section('content')
<h1 class="h3 fw-bold mb-2">Riwayat Penilaian</h1>
<p class="text-muted mb-4">Daftar penilaian yang Anda berikan kepada pegawai lain. Penilaian yang sudah terkirim terkunci dan tidak dapat diubah.</p>
@php
    $statusLabels = ['sent' => ['Terkirim', 'text-bg-success'], 'pending' => ['Belum dikirim', 'text-bg-warning'], 'missed' => ['Tidak dikirim', 'text-bg-secondary']];
@endphp
<div class="card shadow-sm border-0">
    <div class="card-header bg-white border-bottom-0 pt-4 pb-0 d-flex flex-wrap justify-content-between align-items-end gap-3">
        <div>
            <h2 class="h5 fw-bold mb-0">Kiriman Anda</h2>
            <p class="text-muted small mt-1 mb-0">{{ $rows->where('status', 'sent')->count() }} dari {{ $rows->count() }} penilaian terkirim.</p>
        </div>
        @if($periods->count() > 1)
        <form method="GET" class="d-flex gap-2 align-items-end">
            <div><label for="history-period" class="form-label small mb-1">Periode</label>
            <select id="history-period" name="period" class="form-select" onchange="this.form.submit()">
                <option value="">Semua periode</option>
                @foreach($periods as $period)<option value="{{ $period->id }}" @selected(request('period') == $period->id)>{{ $period->name }}</option>@endforeach
            </select></div>
            <noscript><button class="btn btn-outline-primary">Terapkan</button></noscript>
        </form>
        @endif
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table align-middle">
                <thead class="table-light">
                    <tr>
                        <th scope="col">Periode</th>
                        <th scope="col">Pegawai yang Dinilai</th>
                        <th scope="col">Bidang</th>
                        <th scope="col">Status</th>
                        <th scope="col">Tanggal Kirim</th>
                        <th scope="col" class="text-end">Rata-rata Nilai</th>
                        <th scope="col">Rekomendasi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $row)
                        @php [$label, $tone] = $statusLabels[$row['status']]; @endphp
                        <tr data-history-status="{{ $row['status'] }}">
                            <td><span class="fw-semibold">{{ $row['period']->name }}</span><br><span class="small text-muted">{{ $row['period']->status_label }}</span></td>
                            <td>{{ $row['target'] }}</td>
                            <td><span class="text-muted">{{ $row['department'] ?? 'Lintas Bidang' }}</span></td>
                            <td>
                                <span class="badge {{ $tone }}">{{ $label }}</span>
                                @if($row['status'] === 'pending')
                                    <a class="small ms-2" href="{{ route('assessment.create', $row['target_id']) }}">Nilai sekarang</a>
                                @endif
                            </td>
                            <td><span class="small text-muted">{{ $row['assessment'] ? $row['assessment']->created_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i').' WIB' : '-' }}</span></td>
                            <td class="text-end">{{ $row['average'] === null ? '-' : number_format($row['average'], 2, ',', '.') }}</td>
                            <td>{{ $row['assessment'] ? ($row['assessment']->recommendation_status ? 'Ya' : 'Tidak') : '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-5">Belum ada tugas penilaian. Riwayat muncul setelah admin membuka periode penilaian yang melibatkan Anda.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
