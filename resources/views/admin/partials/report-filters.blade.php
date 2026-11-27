<form class="row g-2 align-items-end mb-4 report-filter-form" method="GET">
@if(request()->routeIs('admin.summary'))@if($selectedEmployee)<input type="hidden" name="employee" value="{{ $selectedEmployee }}">@endif<input type="hidden" name="threshold" value="{{ $threshold }}">@endif
@if(auth()->user()->isSuperAdmin())<div class="col-md-3"><label for="report-unit" class="form-label small">OPD</label><select class="form-select" id="report-unit" name="unit"><option value="">Semua OPD</option>@foreach($units as $unit)<option value="{{ $unit->id }}" @selected(request('unit')==$unit->id)>{{ $unit->name }}</option>@endforeach</select></div>@endif
<div class="col-md-3"><label for="report-period" class="form-label small">Periode</label><select class="form-select" name="period" id="report-period">@foreach($periods as $item)<option data-unit="{{ $item->work_unit_id }}" value="{{ $item->id }}" @selected($selectedPeriod?->id===$item->id)>{{ $item->name }} - {{ $item->workUnit->code }}</option>@endforeach</select></div>
<div class="col-md-3"><label for="report-department" class="form-label small">Bidang yang Dinilai</label><select class="form-select" name="department" id="report-department"><option value="">Semua Bidang</option>@foreach($departments as $department)<option value="{{ $department->id }}" @selected(request('department')==$department->id)>{{ $department->name }}</option>@endforeach</select></div>
@if(request()->routeIs('admin.visualizations'))<div class="col-md-6"><label for="report-employee" class="form-label small">Pegawai</label><select id="report-employee" name="employee" class="form-select"><option value="">Seluruh Pegawai</option>@foreach($employees as $employee)<option value="{{ $employee->id }}" @selected($selectedEmployee===$employee->id)>{{ $employee->name }}{{ $employee->nip ? ' / '.$employee->nip : '' }}</option>@endforeach</select></div>@endif
<div class="col-md-3"><button class="btn btn-outline-secondary"><i class="bi bi-funnel me-2" aria-hidden="true"></i>Terapkan</button></div>
</form>
@push('scripts')
<script>
const reportForm=document.querySelector('.report-filter-form'),reportUnit=document.getElementById('report-unit'),reportPeriod=document.getElementById('report-period');
const resetReportContext=()=>{document.getElementById('report-department').value='';const employee=reportForm.querySelector('[name="employee"]');if(employee)employee.value='';const threshold=reportForm.querySelector('[name="threshold"]');if(threshold)threshold.disabled=true;};
if(reportUnit)reportUnit.addEventListener('change',()=>{[...reportPeriod.options].forEach(o=>o.hidden=!!reportUnit.value&&o.dataset.unit!==reportUnit.value);if(reportPeriod.selectedOptions[0]?.hidden)reportPeriod.value=[...reportPeriod.options].find(o=>!o.hidden)?.value??'';resetReportContext();reportForm.requestSubmit();});
reportPeriod.addEventListener('change',()=>{resetReportContext();reportForm.requestSubmit();});
const employeeFilter=document.getElementById('report-employee');if(employeeFilter)employeeFilter.addEventListener('change',()=>{document.querySelectorAll('.visualization-body').forEach(e=>e.hidden=true);document.getElementById('visualization-loading').hidden=false;reportForm.requestSubmit();});
</script>
@endpush
