<?php

namespace App\Http\Controllers;

use App\Models\AssessmentPeriod;
use App\Models\Department;
use App\Models\WorkUnit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class WorkUnitController extends Controller
{
    public function index()
    {
        return view('admin.units.index', ['units' => WorkUnit::with('departments')->orderBy('name')->get()]);
    }

    public function create()
    {
        return view('admin.units.form', ['unit' => new WorkUnit(['is_active' => true])]);
    }

    public function edit(WorkUnit $unit)
    {
        return view('admin.units.form', compact('unit'));
    }

    public function store(Request $request)
    {
        return $this->save($request, new WorkUnit);
    }

    public function update(Request $request, WorkUnit $unit)
    {
        return $this->save($request, $unit);
    }

    private function save(Request $request, WorkUnit $unit)
    {
        $data = $request->validate(['code' => ['required', 'regex:/^[A-Z0-9_-]+$/', 'max:40', Rule::unique('work_units')->ignore($unit->id)], 'name' => 'required|string|max:150', 'is_active' => 'required|boolean']);
        DB::transaction(function () use ($unit, $data) {
            WorkUnit::orderBy('id')->lockForUpdate()->get();
            if ($unit->exists && ! $data['is_active'] && $unit->periods()->where('status', 'open')->exists()) {
                throw ValidationException::withMessages(['is_active' => 'Tutup periode OPD sebelum menonaktifkannya.']);
            }
            $unit->fill($data)->save();
        }, 3);

        return to_route('admin.units.index')->with('success', 'Perangkat daerah berhasil disimpan.');
    }

    public function department(Request $request, WorkUnit $unit)
    {
        $data = $request->validate(['id' => 'nullable|integer', 'code' => ['required', 'regex:/^[A-Z0-9_-]+$/', 'max:40', Rule::unique('departments')->where('work_unit_id', $unit->id)->ignore($request->id)], 'name' => 'required|string|max:150', 'is_active' => 'required|boolean']);
        DB::transaction(function () use ($data, $unit) {
            WorkUnit::orderBy('id')->lockForUpdate()->get();
            abort_unless($unit->fresh()->is_active, 422, 'OPD nonaktif.');
            $department = isset($data['id']) ? $unit->departments()->findOrFail($data['id']) : new Department;
            if ($department->exists && ! $data['is_active'] && AssessmentPeriod::where('work_unit_id', $unit->id)->where('status', 'open')->whereHas('participants', fn ($q) => $q->where('department_id', $department->id))->exists()) {
                throw ValidationException::withMessages(['is_active' => 'Subunit memiliki peserta dalam periode dibuka.']);
            }
            $department->fill(collect($data)->except('id')->all());
            $department->work_unit_id = $unit->id;
            $department->save();
        }, 3);

        return to_route('admin.units.index')->with('success', 'Subunit berhasil disimpan.');
    }
}
