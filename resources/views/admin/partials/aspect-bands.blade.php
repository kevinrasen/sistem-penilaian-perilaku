@php
    // Batang 100% per pertanyaan: porsi jawaban Rendah/Menengah/Tinggi, diurutkan dari porsi Rendah terbesar.
    $bandLabels = ['low' => 'Rendah', 'middle' => 'Menengah', 'high' => 'Tinggi'];
    $percent = fn ($part, $total) => $total ? $part / $total * 100 : 0;
    $answered = $profile['aspects']->where('count', '>', 0)
        ->sortBy([fn ($a, $b) => $percent($b['bands']['low'], $b['count']) <=> $percent($a['bands']['low'], $a['count']),
            fn ($a, $b) => $percent($b['bands']['middle'], $b['count']) <=> $percent($a['bands']['middle'], $a['count'])])->values();
    $unanswered = $profile['aspects']->where('count', 0);
    $fmtPercent = fn ($value) => number_format($value, 0, ',', '.').'%';
@endphp
<section class="{{ $bandsClass ?? '' }}" aria-labelledby="aspect-bands-heading" id="aspect-bands">
    <h2 class="h5 fw-bold mb-1" id="aspect-bands-heading">Sebaran Jawaban per Pertanyaan</h2>
    <p class="small text-muted mb-3">{{ $profile['report_count'] }} laporan valid. Tiap batang = 100% jawaban satu pertanyaan, diurutkan dari porsi rendah terbesar.</p>
    <ul class="aspect-band-legend list-unstyled" aria-label="Keterangan warna">
        <li><span class="aspect-band-swatch band-low" aria-hidden="true"></span>Rendah &lt; {{ $version->low_boundary }}</li>
        <li><span class="aspect-band-swatch band-middle" aria-hidden="true"></span>Menengah {{ $version->low_boundary }} sampai &lt; {{ $version->high_boundary }}</li>
        <li><span class="aspect-band-swatch band-high" aria-hidden="true"></span>Tinggi &ge; {{ $version->high_boundary }}</li>
    </ul>
    @if($answered->isEmpty())
        <p class="text-muted py-4 mb-0">Belum ada laporan valid. Nilai kosong tidak dianggap nol.</p>
    @else
    <ol class="aspect-band-list list-unstyled mb-0">
        @foreach($answered as $aspect)
        @php
            $shares = collect($aspect['bands'])->map(fn ($n) => $percent($n, $aspect['count']));
            $description = collect($bandLabels)->map(fn ($label, $key) => $label.' '.$fmtPercent($shares[$key]).' ('.$aspect['bands'][$key].')')->implode(', ');
        @endphp
        <li class="aspect-band-row" data-aspect-band="{{ $aspect['id'] }}">
            <span class="aspect-band-name">{{ $aspect['name'] }}</span>
            <span class="aspect-band-bar" role="img" aria-label="{{ $aspect['name'] }}: {{ $description }} dari {{ $aspect['count'] }} jawaban">
                @foreach($bandLabels as $key => $label)
                    @if($aspect['bands'][$key] > 0)<span class="aspect-band-segment band-{{ $key }}" style="width: {{ round($shares[$key], 2) }}%" title="{{ $label }}: {{ $aspect['bands'][$key] }} jawaban ({{ $fmtPercent($shares[$key]) }})"></span>@endif
                @endforeach
            </span>
            <span class="aspect-band-value">{{ $fmtPercent($shares['low']) }} rendah</span>
        </li>
        @endforeach
    </ol>
    @if($unanswered->isNotEmpty())<p class="small text-muted mt-3 mb-0">Belum ada jawaban: {{ $unanswered->pluck('name')->implode(', ') }}.</p>@endif
    @endif
</section>
