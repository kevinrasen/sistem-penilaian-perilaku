<form class="row g-2 align-items-end mb-4 report-filter-form" method="GET">
@if(request()->routeIs('admin.summary') && $selectedEmployee)<input type="hidden" name="employee" value="{{ $selectedEmployee }}">@endif
@if(auth()->user()->isSuperAdmin())<div class="col-md-3"><label for="report-unit" class="form-label small">OPD</label><select class="form-select" id="report-unit" name="unit"><option value="">Semua OPD</option>@foreach($units as $unit)<option value="{{ $unit->id }}" @selected(request('unit')==$unit->id)>{{ $unit->name }}</option>@endforeach</select></div>@endif
<div class="col-md-3"><label for="report-period" class="form-label small">Periode</label><select class="form-select" name="period" id="report-period">@foreach($periods as $item)<option data-unit="{{ $item->work_unit_id }}" value="{{ $item->id }}" @selected($selectedPeriod?->id===$item->id)>{{ $item->name }} - {{ $item->workUnit->code }}</option>@endforeach</select></div>
@unless(request()->routeIs('admin.visualizations') && $selectedEmployee)
<div class="col-md-3"><label for="report-department" class="form-label small">Bidang yang Dinilai</label><select class="form-select" name="department" id="report-department"><option value="">Semua Bidang</option>@foreach($departments as $department)<option value="{{ $department->id }}" @selected(request('department')==$department->id)>{{ $department->name }}</option>@endforeach</select></div>
@endunless
@if(request()->routeIs('admin.visualizations'))
<input type="hidden" name="view" value="{{ $view ?? 'opd' }}">
@if($selectedEmployee)<input type="hidden" name="employee" value="{{ $selectedEmployee }}">@endif
@endif
<div class="col-md-3"><button class="btn btn-outline-secondary"><i class="bi bi-funnel me-2" aria-hidden="true"></i>Terapkan</button></div>
</form>
@push('scripts')
<script>
const reportForm=document.querySelector('.report-filter-form'),reportUnit=document.getElementById('report-unit'),reportPeriod=document.getElementById('report-period');
const resetReportContext=()=>{const reportDepartment=document.getElementById('report-department');if(reportDepartment)reportDepartment.value='';const employee=reportForm.querySelector('[name="employee"]');if(employee)employee.value='';};
if(reportUnit)reportUnit.addEventListener('change',()=>{[...reportPeriod.options].forEach(o=>o.hidden=!!reportUnit.value&&o.dataset.unit!==reportUnit.value);if(reportPeriod.selectedOptions[0]?.hidden)reportPeriod.value=[...reportPeriod.options].find(o=>!o.hidden)?.value??'';resetReportContext();reportForm.requestSubmit();});
reportPeriod.addEventListener('change',()=>{resetReportContext();reportForm.requestSubmit();});
</script>
@endpush
