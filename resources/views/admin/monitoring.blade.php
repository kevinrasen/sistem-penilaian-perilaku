@extends('layouts.app')
@section('page-title', 'Monitoring Penilaian')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/monitoring.css') }}?v={{ filemtime(public_path('css/monitoring.css')) }}">
@endpush
@section('content')
@php
    $total = $scopedTasks->count();
    $done = $scopedTasks->where('completed', true)->count();
    $hasProgress = $period && !$period->is_legacy && $total > 0;
    $percent = $hasProgress ? round($done / $total * 100) : null;
    $evaluatorCount = $scopedTasks->pluck('evaluator_id')->unique()->count();
@endphp
<div class="monitor-page">
    <header class="monitor-page-heading">
        <div><h1 class="h3 fw-bold mb-2">Monitoring Penilaian</h1><p class="text-muted mb-0">{{ $period?->name ?? 'Belum ada periode' }} @if($period)&middot; {{ $period->workUnit->name }}@endif</p></div>
        <button class="btn btn-outline-secondary monitor-print" id="print-monitoring" type="button" title="Cetak kelompok penilai pada halaman ini"><i class="bi bi-printer me-2" aria-hidden="true"></i>Cetak</button>
    </header>
    <x-form-errors />
    <div class="monitor-print-context">Halaman {{ $groups->currentPage() }} dari {{ $groups->lastPage() }} &middot; Dicetak {{ now('Asia/Jakarta')->format('d M Y H:i') }} WIB. Hanya kelompok pada halaman ini; rincian target mengikuti filter aktif.</div>
    <section class="monitor-overview" aria-label="Ringkasan monitoring">
        <div class="monitor-overview-progress"><div><span class="monitor-caption">Progres Periode</span><strong class="monitor-value">{{ $percent === null ? '-' : $percent.'%' }}</strong><small class="text-muted">{{ $hasProgress ? $done.' dari '.$total.' tugas selesai' : ($period?->is_legacy ? 'Target historis tidak tersedia' : 'Belum ada tugas penilaian') }}</small></div><div class="monitor-ring" style="--completion:{{ $percent ?? 0 }}%" aria-hidden="true"><span>{{ $percent === null ? '-' : $percent.'%' }}</span></div></div>
        <div><span class="monitor-caption">Kelompok Penilai</span><strong class="monitor-value">{{ $evaluatorCount }}</strong><small class="text-muted">Dalam cakupan periode, bidang, dan jenjang</small></div>
        <div><span class="monitor-caption">Skala Versi</span><strong class="monitor-value">{{ $period ? $period->version->scale_min.'-'.$period->version->scale_max : '-' }}</strong><small class="text-muted">{{ $period ? $period->version->title.' / v'.$period->version->number : 'Pilih periode penilaian' }}</small></div>
    </section>
    <p class="monitor-scope small text-muted">Progres berdasarkan seluruh tugas pada periode, bidang, dan jenjang yang dipilih. Pencarian dan status menyaring daftar penilai serta target di bawah.</p>
    <section class="monitor-workspace" aria-label="Daftar penilai">
        <form method="GET" class="monitor-filter-grid" id="monitor-filters">
            <div class="monitor-search"><label for="q" class="form-label">Nama Penilai / Target</label><div class="monitor-search-field"><i class="bi bi-search" aria-hidden="true"></i><input id="q" name="q" class="form-control" placeholder="Cari penilai atau target..." value="{{ request('q') }}" maxlength="100"></div></div>
            @if(auth()->user()->isSuperAdmin())<div><label for="unit" class="form-label">OPD</label><select id="unit" name="unit" class="form-select"><option value="">Semua OPD</option>@foreach($units as $unit)<option value="{{ $unit->id }}" @selected(request('unit')==$unit->id)>{{ $unit->name }}</option>@endforeach</select></div>@endif
            <div><label for="period" class="form-label">Periode</label><select id="period" name="period" class="form-select">@forelse($periods as $item)<option data-unit="{{ $item->work_unit_id }}" value="{{ $item->id }}" @selected($period?->id===$item->id)>{{ $item->name }} - {{ $item->workUnit->code }}</option>@empty<option value="">Belum ada periode</option>@endforelse</select></div>
            <div><label for="department" class="form-label">Bidang Penilai</label><select id="department" name="department" class="form-select"><option value="">Semua Bidang</option>@foreach($departments as $department)<option value="{{ $department->id }}" @selected(request('department')==$department->id)>{{ $department->name }}</option>@endforeach</select></div>
            <div><label for="level" class="form-label">Level Dinas Penilai</label><select id="level" name="level" class="form-select"><option value="">Semua Jenjang</option>@foreach([1=>'Kadis',2=>'Kabid',3=>'Staff'] as $level=>$label)<option value="{{ $level }}" @selected(request('level')==$level)>{{ $label }}</option>@endforeach</select></div>
            <div><label for="status" class="form-label">Status Tugas</label><select id="status" name="status" class="form-select"><option value="">Semua Status</option><option value="pending" @selected(request('status')==='pending')>Belum Selesai</option><option value="completed" @selected(request('status')==='completed')>Selesai</option></select></div>
            <button class="btn btn-outline-secondary monitor-apply"><i class="bi bi-funnel me-2" aria-hidden="true"></i>Terapkan</button>
        </form>
        @if($period?->is_legacy)
            <p class="text-muted monitor-empty">Arsip awal tidak memiliki target atau progres historis.</p>
        @else
        <div class="monitor-column-headings" aria-hidden="true"><span>Penilai</span><span>Jenjang / Bidang</span><span>Progres Tugas</span><span>Status</span><span></span></div>
        @forelse($groups as $group)
            @php
                $groupDone = $group['all']->where('completed', true)->count();
                $groupTotal = $group['all']->count();
                $groupPending = $groupTotal - $groupDone;
                $groupPercent = $groupTotal ? round($groupDone / $groupTotal * 100) : 0;
            @endphp
            <details class="monitor-group">
                <summary>
                    <span class="monitor-person"><span class="profile-avatar avatar-initial monitor-avatar" aria-hidden="true">{{ mb_substr($group['name'], 0, 1) }}</span><span><strong>{{ $group['name'] }}</strong><small class="text-muted">{{ $groupTotal }} target</small></span></span>
                    <span class="monitor-position"><strong>{{ [1=>'Kadis',2=>'Kabid',3=>'Staff'][$group['level']] ?? 'Jenjang belum tersedia' }}</strong><small class="text-muted">{{ $group['department'] ?? 'Lintas Bidang' }}</small></span>
                    <span class="monitor-task-progress"><span class="progress" role="progressbar" aria-label="Progres {{ $group['name'] }}" aria-valuenow="{{ $groupPercent }}" aria-valuemin="0" aria-valuemax="100"><span class="progress-bar" style="width:{{ $groupPercent }}%"></span></span><small class="text-muted">{{ $groupDone }} dari {{ $groupTotal }} selesai</small></span>
                    <span class="monitor-task-status"><span class="badge {{ $groupPending ? 'monitor-pending' : 'text-bg-success' }}">{{ $groupPending ? $groupPending.' tertunda' : 'Selesai' }}</span></span>
                    <span class="monitor-disclosure" aria-hidden="true"><i class="bi bi-chevron-down"></i></span>
                </summary>
                <div class="monitor-target-context small text-muted">Pegawai yang Dinilai &middot; {{ $group['tasks']->count() }} target sesuai filter</div>
                <div class="table-responsive monitor-target-table"><table class="table align-middle"><thead><tr><th>Pegawai yang Dinilai</th><th>Status</th><th>Pengingat Terakhir (WIB)</th></tr></thead><tbody>
                @foreach($group['tasks'] as $task)<tr><td>{{ $task->evaluatee_name }}</td><td><span class="badge {{ $task->completed ? 'text-bg-success' : 'monitor-pending' }}">{{ $task->completed ? 'Selesai' : 'Belum Selesai' }}</span>@if(!$task->evaluator->is_active || !$task->evaluatee->is_active)<div class="small text-danger">Akun terkait nonaktif</div>@endif</td><td>{{ $task->reminded_at?->timezone('Asia/Jakarta')->format('d M Y H:i') ?? '-' }}</td></tr>@endforeach
                </tbody></table></div>
            </details>
        @empty
            <div class="monitor-empty"><h2 class="h5">{{ $period ? 'Tidak ada penilai yang sesuai.' : 'Belum ada periode penilaian.' }}</h2><p class="text-muted mb-0">{{ $period ? 'Periksa filter atau pilih periode lain.' : 'Data monitoring tersedia setelah periode dan tugas penilaian dibuat.' }}</p></div>
        @endforelse
        @endif
        <footer class="monitor-pagination">
            <span class="small text-muted">{{ $groups->firstItem() ?? 0 }}-{{ $groups->lastItem() ?? 0 }} dari {{ $groups->total() }} penilai</span>
            <div class="monitor-page-size"><label for="per_page" class="form-label mb-0">Penilai per Halaman</label><select id="per_page" name="per_page" form="monitor-filters" class="form-select">@foreach([10,25,50,100] as $size)<option value="{{ $size }}" @selected(request('per_page',10)==$size)>{{ $size }}</option>@endforeach</select></div>
            {{ $groups->links() }}
        </footer>
    </section>
    @if(!$period?->is_legacy && $scopedTasks->isNotEmpty())
    <div class="monitor-secondary-actions">
        <details class="monitor-department-progress"><summary class="fw-semibold">Progres per Bidang Penilai</summary><div class="mt-3">
            @foreach($scopedTasks->groupBy(fn($t)=>$t->evaluator_department ?? 'Lintas Bidang') as $department=>$tasks)
                @php $count=$tasks->where('completed',true)->count(); $departmentPercent=round($count/$tasks->count()*100); @endphp
                <div class="mb-3"><div class="d-flex justify-content-between gap-3 small mb-1"><span>{{ $department }}</span><span>{{ $count }}/{{ $tasks->count() }} ({{ $departmentPercent }}%)</span></div><div class="progress" role="progressbar" aria-label="{{ $department }}" aria-valuenow="{{ $departmentPercent }}" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar" style="width:{{ $departmentPercent }}%"></div></div></div>
            @endforeach
        </div></details>
        @if(auth()->user()->isSuperAdmin() && $period?->acceptsSubmissions())<form method="POST" action="{{ route('admin.monitoring.remind',$period) }}">@csrf<button class="btn btn-outline-primary" @disabled($done===$total)><i class="bi bi-bell me-2" aria-hidden="true"></i>Kirim Pengingat</button></form>@endif
    </div>
    @endif
</div>
@endsection
@push('scripts')
<script>
const monitoringFilters = document.getElementById('monitor-filters');
const monitoringUnit = document.getElementById('unit');
const monitoringPeriod = document.getElementById('period');
if (monitoringUnit) monitoringUnit.addEventListener('change', () => {
    [...monitoringPeriod.options].forEach(option => option.hidden = !!monitoringUnit.value && option.dataset.unit !== monitoringUnit.value);
    if (monitoringPeriod.selectedOptions[0]?.hidden) monitoringPeriod.value = [...monitoringPeriod.options].find(option => !option.hidden)?.value ?? '';
    document.getElementById('department').value = '';
    monitoringFilters.requestSubmit();
});
monitoringPeriod.addEventListener('change', () => { document.getElementById('department').value = ''; monitoringFilters.requestSubmit(); });
document.getElementById('per_page').addEventListener('change', () => monitoringFilters.requestSubmit());
document.getElementById('print-monitoring').addEventListener('click', () => window.print());
let monitoringPrintState = [];
window.addEventListener('beforeprint', () => {
    monitoringPrintState = [...document.querySelectorAll('.monitor-group')].map(group => ({ group, open: group.open }));
    monitoringPrintState.forEach(({ group }) => group.open = true);
});
window.addEventListener('afterprint', () => monitoringPrintState.forEach(({ group, open }) => group.open = open));
</script>
@endpush
