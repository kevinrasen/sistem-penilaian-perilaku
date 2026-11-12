@extends('layouts.app')
@section('page-title','Monitoring Penilaian')
@section('content')
<h1 class="h3 fw-bold mb-4">Monitoring Penilaian</h1><x-form-errors />
<form method="GET" class="row g-2 align-items-end mb-4" id="monitor-filters">
@if(auth()->user()->isSuperAdmin())<div class="col-md-3"><label for="unit" class="form-label small">OPD</label><select id="unit" name="unit" class="form-select"><option value="">Semua OPD</option>@foreach($units as $unit)<option value="{{ $unit->id }}" @selected(request('unit')==$unit->id)>{{ $unit->name }}</option>@endforeach</select></div>@endif
<div class="col-md-3"><label for="period" class="form-label small">Periode</label><select id="period" name="period" class="form-select">@foreach($periods as $item)<option data-unit="{{ $item->work_unit_id }}" value="{{ $item->id }}" @selected($period?->id===$item->id)>{{ $item->name }} - {{ $item->workUnit->code }}</option>@endforeach</select></div>
<div class="col-md-3"><label for="department" class="form-label small">Bidang Penilai</label><select id="department" name="department" class="form-select"><option value="">Semua Bidang</option>@foreach($departments as $department)<option value="{{ $department->id }}" @selected(request('department')==$department->id)>{{ $department->name }}</option>@endforeach</select></div>
<div class="col-md-3"><label for="level" class="form-label small">Level Dinas Penilai</label><select id="level" name="level" class="form-select"><option value="">Semua Jenjang</option>@foreach([1=>'Kadis',2=>'Kabid',3=>'Staff'] as $level=>$label)<option value="{{ $level }}" @selected(request('level')==$level)>{{ $label }}</option>@endforeach</select></div>
<div class="col-md-3"><label for="q" class="form-label small">Nama Penilai / Target</label><input id="q" name="q" class="form-control" value="{{ request('q') }}" maxlength="100"></div>
<div class="col-md-3"><label for="status" class="form-label small">Status Tugas</label><select id="status" name="status" class="form-select"><option value="">Semua</option><option value="pending" @selected(request('status')==='pending')>Belum Selesai</option><option value="completed" @selected(request('status')==='completed')>Selesai</option></select></div>
<div class="col-md-3"><label for="per_page" class="form-label small">Penilai per Halaman</label><select id="per_page" name="per_page" class="form-select">@foreach([10,25,50,100] as $size)<option value="{{ $size }}" @selected(request('per_page',10)==$size)>{{ $size }}</option>@endforeach</select></div><div class="col-md-3"><button class="btn btn-outline-secondary"><i class="bi bi-funnel me-2"></i>Terapkan</button></div>
</form>
@if($period?->is_legacy)<p class="text-muted">Arsip awal tidak memiliki target atau progres historis.</p>
@else
@php $total=$scopedTasks->count();$done=$scopedTasks->where('completed',true)->count(); @endphp
<div class="row border-top border-bottom py-3 mb-4"><div class="col-4"><div class="small text-muted">Total Tugas</div><strong class="h3">{{ $total }}</strong></div><div class="col-4"><div class="small text-muted">Selesai</div><strong class="h3 text-success">{{ $done }}</strong></div><div class="col-4"><div class="small text-muted">Penyelesaian</div><strong class="h3">{{ $total?round($done/$total*100):0 }}%</strong></div></div>
<p class="small text-muted">Progres berdasarkan seluruh tugas pada periode, bidang, dan jenjang yang dipilih.</p>
@foreach($scopedTasks->groupBy(fn($t)=>$t->evaluator_department??'Lintas Bidang') as $department=>$tasks)
@php $count=$tasks->where('completed',true)->count();$percent=round($count/$tasks->count()*100); @endphp
<div class="mb-3"><div class="d-flex justify-content-between gap-3 small mb-1"><span>{{ $department }}</span><span class="text-nowrap">{{ $count }}/{{ $tasks->count() }} ({{ $percent }}%)</span></div><div class="progress" role="progressbar" aria-label="{{ $department }}" aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100" style="height:10px"><div class="progress-bar bg-success" style="width:{{ $percent }}%"></div></div></div>
@endforeach
@if(auth()->user()->isSuperAdmin()&&$period?->acceptsSubmissions())<form method="POST" class="my-4" action="{{ route('admin.monitoring.remind',$period) }}">@csrf<button class="btn btn-outline-primary" @disabled($done===$total)><i class="bi bi-bell me-2"></i>Kirim Pengingat</button></form>@endif
<div class="border-top mt-4">
@forelse($groups as $group)
@php $groupDone=$group['all']->where('completed',true)->count();$groupTotal=$group['all']->count();$groupPercent=$groupTotal?round($groupDone/$groupTotal*100):0; @endphp
<details class="py-3 border-bottom monitor-group"><summary>
<span class="profile-avatar avatar-initial" aria-hidden="true" style="width:36px;height:36px;font-size:12px">{{ mb_substr($group['name'],0,1) }}</span>
<span style="min-width:0;flex:1"><strong>{{ $group['name'] }}</strong><small class="d-block text-muted">{{ [1=>'Kadis',2=>'Kabid',3=>'Staff'][$group['level']]??'Jenjang belum tersedia' }} &middot; {{ $group['department']??'Lintas Bidang' }}</small></span>
<span class="monitor-meter"><span class="progress mb-2" role="progressbar" aria-label="Progres {{ $group['name'] }}" aria-valuenow="{{ $groupPercent }}" aria-valuemin="0" aria-valuemax="100"><span class="progress-bar" style="width:{{ $groupPercent }}%"></span></span><small class="text-muted">{{ $groupDone }}/{{ $groupTotal }} tugas selesai</small></span>
</summary>
<div class="small text-muted mt-2 mb-3">{{ $group['department']??'Lintas Bidang' }} &middot; {{ [1=>'Kadis',2=>'Kabid',3=>'Staff'][$group['level']]??'Jenjang belum tersedia' }} &middot; {{ $group['tasks']->count() }} target sesuai filter</div>
<div class="table-responsive" style="max-height:420px"><table class="table align-middle" style="min-width:640px"><thead><tr><th>Pegawai yang Dinilai</th><th>Status</th><th>Pengingat Terakhir (WIB)</th></tr></thead><tbody>
@foreach($group['tasks'] as $task)<tr><td>{{ $task->evaluatee_name }}</td><td><span class="badge {{ $task->completed?'text-bg-success':'text-bg-secondary' }}">{{ $task->completed?'Selesai':'Belum Selesai' }}</span>@if(!$task->evaluator->is_active||!$task->evaluatee->is_active)<div class="small text-danger">Akun terkait nonaktif</div>@endif</td><td>{{ $task->reminded_at?->timezone('Asia/Jakarta')->format('d M Y H:i')??'-' }}</td></tr>@endforeach
</tbody></table></div></details>
@empty<p class="text-muted text-center py-4">Tidak ada penilai yang sesuai.</p>@endforelse
</div><div class="small text-muted mt-3 mb-2">{{ $groups->firstItem()??0 }}-{{ $groups->lastItem()??0 }} dari {{ $groups->total() }} penilai</div>{{ $groups->links() }}
@endif
@endsection
@push('scripts')
<script>
const unit=document.getElementById('unit');if(unit)unit.addEventListener('change',()=>{const periods=document.getElementById('period');[...periods.options].forEach(o=>o.hidden=!!unit.value&&o.dataset.unit!==unit.value);if(periods.selectedOptions[0]?.hidden)periods.value=[...periods.options].find(o=>!o.hidden)?.value??'';document.getElementById('department').value='';document.getElementById('monitor-filters').requestSubmit();});
document.getElementById('period').addEventListener('change',()=>{document.getElementById('department').value='';document.getElementById('monitor-filters').requestSubmit();});
</script>
@endpush
