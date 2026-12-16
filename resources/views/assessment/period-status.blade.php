@if($period)
<div class="border-top border-bottom py-3 mb-4"><strong>{{ $period->name }}</strong><span class="d-block small text-muted">Batas akhir {{ $period->ends_on->translatedFormat('d M Y') }} WIB</span></div>
@if($reminderCount > 0)<div class="alert alert-info" role="status"><i class="bi bi-bell me-2"></i>Admin mengingatkan Anda untuk menyelesaikan {{ $reminderCount }} tugas penilaian yang masih tertunda.</div>@endif
@else
<p class="text-muted border-top border-bottom py-3 mb-4">Belum ada periode penilaian yang sedang berlangsung.</p>
@endif
