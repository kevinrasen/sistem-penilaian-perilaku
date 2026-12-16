@php
    $categories = ['low' => ['Rendah', '#b92e3c'], 'middle' => ['Sedang', '#996a00'], 'high' => ['Tinggi', '#146c43']];
    $counts = $summaries->countBy(fn($row) => $row['insight']['category']);
    $awaiting = $progressTasks->pluck('evaluatee_id')->unique()->diff($summaries->where('evaluator_count', '>', 0)->pluck('employee.id'))->count();
@endphp
<div class="insight-summary" aria-label="Kesimpulan hasil penilaian">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2"><h3 class="h5 fw-bold mb-0">Kesimpulan Hasil</h3><span class="badge text-bg-secondary">Aturan sementara</span></div>
    @if($summaries->where('evaluator_count', '>', 0)->isEmpty())
        <p class="text-muted mt-3 mb-0">Belum ada laporan valid untuk menyusun kesimpulan. Nilai kosong tidak dianggap rendah.</p>
    @else
        <div class="insight-categories">
        @foreach($categories as $key => [$label, $color])
            <span class="insight-category"><span class="scale-dot" style="background:{{ $color }}"></span><strong>{{ $counts->get($key, 0) }}</strong> pegawai &middot; {{ $label }}</span>
        @endforeach
        </div>
        <p class="small text-muted">{{ $summaries->sum('evaluator_count') }} laporan valid; {{ $summaries->sum('excluded_count') }} laporan dikecualikan. @if($selectedPeriod && !$selectedPeriod->is_legacy){{ $awaiting }} pegawai bertugas belum memiliki laporan valid.@else Kelengkapan tugas arsip tidak tersedia.@endif Cakupan mengikuti filter aktif.</p>
        <p class="mb-3">@if($counts->get('low', 0))Prioritaskan peninjauan umpan balik untuk {{ $counts->get('low') }} pegawai dalam kategori rendah.@else Tidak ada rata-rata pegawai dalam kategori rendah pada laporan valid yang tersedia.@endif Hasil ini bukan penetapan kelayakan kenaikan jabatan.</p>
    @endif
    <details>
        <summary>Dasar interpretasi dan batas kategori</summary>
        <div class="small text-muted mt-3">
            <p>Rata-rata seluruh pertanyaan dan penilai valid berbobot sama, dalam skala asli {{ $version->scale_min }} sampai {{ $version->scale_max }}. Kategori dihitung sebelum pembulatan; skor antarversi tidak digabung.</p>
            <ul><li>Rendah: skor &lt; {{ $version->low_boundary }}.</li><li>Sedang: {{ $version->low_boundary }} &le; skor &lt; {{ $version->high_boundary }}.</li><li>Tinggi: skor &ge; {{ $version->high_boundary }}.</li></ul>
            <p>Ambang berasal dari {{ $version->title }} v{{ $version->number }}, bukan persentase UAT atau standar nasional yang telah disahkan. Filter batas laporan rendah tidak mengubah kategori kesimpulan. Validasi rubrik, bobot, kecukupan penilai, dan ambang oleh instansi yang berwenang masih diperlukan.</p>
            <p class="mb-0">Acuan metodologis: <a href="https://www.opm.gov/policy-data-oversight/performance-management/reference-materials/articles/developing-performance-standards/" target="_blank" rel="noopener">standar kinerja terukur (OPM)</a> dan <a href="https://www.oecd.org/en/publications/handbook-on-constructing-composite-indicators-methodology-and-user-guide_9789264043466-en.html" target="_blank" rel="noopener">agregasi indikator (OECD/JRC, 2008)</a>. Keduanya tidak menetapkan ambang angka untuk sistem ini.</p>
        </div>
    </details>
</div>
