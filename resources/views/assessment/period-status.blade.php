@php
    $pendingCount = isset($evaluableUsers) ? $evaluableUsers->whereNotIn('id', $myAssessments ?? [])->count() : 0;
    $showTaskLink = $showTaskLink ?? false;
@endphp
@if($period)
<div class="period-callout" role="status">
    <span class="icon-tile" aria-hidden="true"><i class="bi bi-calendar-event"></i></span>
    <div class="period-callout-copy">
        <strong>@if($pendingCount > 0){{ $pendingCount }} pegawai menunggu penilaian Anda @elseif(isset($evaluableUsers) && $evaluableUsers->isNotEmpty())Semua penilaian sudah Anda kirim @else{{ $period->name }}@endif</strong>
        <span>{{ $period->name }} &middot; Batas akhir {{ $period->ends_on->translatedFormat('d M Y') }} WIB</span>
    </div>
    @if($showTaskLink && $pendingCount > 0)<a class="period-callout-action" href="{{ route('assessment.index') }}">Buka daftar tugas<i class="bi bi-arrow-right ms-2" aria-hidden="true"></i></a>@endif
</div>
@if($reminderCount > 0)<div class="alert alert-info" role="status"><i class="bi bi-bell me-2"></i>Admin mengingatkan Anda untuk menyelesaikan {{ $reminderCount }} tugas penilaian yang masih tertunda.</div>@endif
@else
<div class="period-callout is-empty" role="status"><span class="icon-tile" aria-hidden="true"><i class="bi bi-calendar-x"></i></span><div class="period-callout-copy"><strong>Belum ada periode penilaian yang sedang berlangsung.</strong><span>Tugas penilaian akan muncul di sini setelah admin membuka periode.</span></div></div>
@endif
