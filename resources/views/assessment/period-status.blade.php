@php
    $pendingCount = isset($evaluableUsers) ? $evaluableUsers->whereNotIn('id', $myAssessments ?? [])->count() : 0;
    $showTaskLink = $showTaskLink ?? false;
@endphp
@if($period)
@php
    $taskTotal = isset($evaluableUsers) ? $evaluableUsers->count() : 0;
    $taskPercent = $taskTotal ? round(($taskTotal - $pendingCount) / $taskTotal * 100) : null;
    $daysLeft = $period->status === 'open' ? max(0, (int) now('Asia/Jakarta')->startOfDay()->diffInDays($period->ends_on->copy()->startOfDay(), false)) : null;
@endphp
<div class="period-callout" role="status">
    @if($taskPercent !== null)
    <span class="dash-ring is-small" style="--completion:{{ $taskPercent }}%" role="img" aria-label="{{ $taskTotal - $pendingCount }} dari {{ $taskTotal }} penilaian terkirim"><span>{{ $taskPercent }}%</span></span>
    @else
    <span class="icon-tile" aria-hidden="true"><i class="bi bi-calendar-event"></i></span>
    @endif
    <div class="period-callout-copy">
        <strong>@if($pendingCount > 0){{ $pendingCount }} pegawai menunggu penilaian Anda @elseif(isset($evaluableUsers) && $evaluableUsers->isNotEmpty())Semua penilaian sudah Anda kirim @else{{ $period->name }}@endif</strong>
        <span>{{ $period->name }} &middot; Batas akhir {{ $period->ends_on->translatedFormat('d M Y') }} WIB @if($daysLeft !== null)&middot; sisa {{ $daysLeft }} hari @endif</span>
    </div>
    @if($showTaskLink && $pendingCount > 0)<a class="period-callout-action" href="{{ route('assessment.index') }}">Buka daftar tugas<i class="bi bi-arrow-right ms-2" aria-hidden="true"></i></a>@endif
</div>
@else
<div class="period-callout is-empty" role="status"><span class="icon-tile" aria-hidden="true"><i class="bi bi-calendar-x"></i></span><div class="period-callout-copy"><strong>Belum ada periode penilaian yang sedang berlangsung.</strong><span>Tugas penilaian akan muncul di sini setelah admin membuka periode.</span></div></div>
@endif
