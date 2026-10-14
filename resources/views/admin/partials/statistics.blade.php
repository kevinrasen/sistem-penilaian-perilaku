@php
$validSummaries=$summaries->filter(fn($s)=>$s['evaluator_count']>0);
$lowReports=$validSummaries->sum(fn($s)=>collect($s['report_scores'])->filter(fn($score)=>$score<$threshold)->count());
$lowEmployees=$validSummaries->filter(fn($s)=>collect($s['report_scores'])->contains(fn($score)=>$score<$threshold))->count();
@endphp
<div class="row g-3 border-top border-bottom py-3 mb-4 dashboard-statistics">
<div class="col-6 col-lg-3"><div class="small text-muted">Total Laporan</div><div class="h3 fw-bold mb-0">{{ $assessments->count() }}</div></div>
<div class="col-6 col-lg-3"><div class="small text-muted">Pegawai dengan Nilai Valid</div><div class="h3 fw-bold mb-0">{{ $validSummaries->count() }}</div></div>
<div class="col-6 col-lg-3"><div class="small text-muted">Laporan di Bawah Batas</div><div id="low-report-total" class="h3 fw-bold text-danger mb-0">{{ $lowReports }}</div></div>
<div class="col-6 col-lg-3"><div class="small text-muted">Pegawai dengan Laporan Rendah</div><div id="low-employee-total" class="h3 fw-bold mb-0">{{ $lowEmployees }}</div></div>
</div>
