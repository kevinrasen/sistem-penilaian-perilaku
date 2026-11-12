@php
$validSummaries=$summaries->filter(fn($s)=>$s['evaluator_count']>0);
$lowReports=$validSummaries->sum(fn($s)=>collect($s['report_scores'])->filter(fn($score)=>$score<$threshold)->count());
$lowEmployees=$validSummaries->filter(fn($s)=>collect($s['report_scores'])->contains(fn($score)=>$score<$threshold))->count();
@endphp
<div class="row g-3 mb-4 dashboard-statistics">
<div class="col-6 col-xl-3"><x-metric label="Total Laporan" :value="$assessments->count()" icon="file-earmark-text" /></div>
<div class="col-6 col-xl-3"><x-metric label="Pegawai dengan Nilai Valid" :value="$validSummaries->count()" icon="people" tone="green" /></div>
<div class="col-6 col-xl-3"><x-metric label="Laporan di Bawah Batas" :value="$lowReports" icon="exclamation-circle" tone="red" value-id="low-report-total" /></div>
<div class="col-6 col-xl-3"><x-metric label="Pegawai dengan Laporan Rendah" :value="$lowEmployees" icon="person-exclamation" tone="amber" value-id="low-employee-total" /></div>
</div>
