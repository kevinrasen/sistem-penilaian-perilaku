@php($validSummaries = $summaries->filter(fn($s) => $s['evaluator_count'] > 0))
<div class="row g-3 mb-4 dashboard-statistics">
<div class="col-6"><x-metric label="Total Laporan" :value="$assessments->count()" icon="file-earmark-text" /></div>
<div class="col-6"><x-metric label="Pegawai dengan Nilai Valid" :value="$validSummaries->count()" icon="people" tone="green" /></div>
</div>
