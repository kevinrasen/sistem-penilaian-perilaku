@php $insight = $summary['insight']; @endphp
<div class="insight-employee">
    <h4 class="h6 fw-bold">Kesimpulan &middot; {{ ['low'=>'Rendah', 'middle'=>'Sedang', 'high'=>'Tinggi', 'unavailable'=>'Belum tersedia'][$insight['category']] }}</h4>
    <p class="small text-muted">{{ $insight['provisional'] ? 'Hasil sementara: periode belum ditutup atau data belum lengkap/terverifikasi.' : 'Tugas penilaian lengkap dan periode telah ditutup; interpretasi tetap memakai aturan sementara.' }}
        {{ $summary['evaluator_count'] }} laporan valid
        @if($insight['expected'] !== null)
            dari {{ $insight['expected'] }} tugas.
        @endif
    </p>
    @if($insight['category'] !== 'unavailable')
        @if($insight['balanced'])<p>Rata-rata seluruh aspek sama; tidak ada aspek yang lebih menonjol secara relatif.</p>
        @else<p class="mb-1"><strong>Skor relatif tertinggi:</strong> {{ implode(', ', $insight['highest']) }}.</p><p><strong>Prioritas pembahasan:</strong> {{ implode(', ', $insight['lowest']) }}.</p>@endif
    @endif
    <p class="mb-0"><strong>Tindak lanjut:</strong> {{ $insight['action'] }} Rekomendasi ini bukan keputusan kenaikan jabatan.</p>
</div>
