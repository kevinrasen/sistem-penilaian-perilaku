<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\AssessmentPeriod;
use App\Models\Department;
use App\Models\WorkUnit;
use App\Services\IdentityPhoto;
use App\Services\OpdScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class WorkUnitController extends Controller
{
    public function index(Request $request, OpdScope $scope)
    {
        $request->validate(['unit' => 'nullable|integer|exists:work_units,id']);
        // Admin OPD hanya melihat unitnya sendiri untuk mengelola subunit/bidang.
        $units = WorkUnit::with('departments')->when($scope->lockedUnitId(), fn ($q, $id) => $q->whereKey($id))->orderBy('name')->get();
        abort_if($request->filled('unit') && ! $units->contains('id', (int) $request->unit), 403);
        $selectedUnit = $request->filled('unit') ? $units->firstWhere('id', (int) $request->unit) : $units->first();

        return view('admin.units.index', compact('units', 'selectedUnit'));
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
        $data = $request->validate(['code' => ['required', 'regex:/^[A-Z0-9_-]+$/', 'max:40', Rule::unique('work_units')->ignore($unit->id)],
            'institution_code' => ['sometimes', 'nullable', 'string', 'regex:/^[A-Z0-9._-]+$/', 'max:40', Rule::unique('work_units')->ignore($unit->id)],
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048|dimensions:max_width=4096,max_height=4096', 'remove_photo' => 'sometimes|boolean',
            'name' => 'required|string|max:150', 'is_active' => 'required|boolean']);
        app(IdentityPhoto::class)->save($unit, $request->file('photo'), $request->boolean('remove_photo'), 'logo_path', 'opd-photos', function () use ($unit, $data) {
            WorkUnit::orderBy('id')->lockForUpdate()->get();
            if ($unit->exists) {
                $unit->refresh();
            }
            if ($unit->exists && ! $data['is_active'] && $unit->periods()->where('status', 'open')->exists()) {
                throw ValidationException::withMessages(['is_active' => 'Tutup periode OPD sebelum menonaktifkannya.']);
            }
            $unit->fill(collect($data)->except(['photo', 'remove_photo'])->all())->save();
        });

        ActivityLog::record('structure', 'unit_saved', 'Menyimpan perangkat daerah '.$unit->name, $unit, $unit->id);

        return to_route('admin.units.index', ['unit' => $unit->id])->with('success', 'Perangkat daerah berhasil disimpan.');
    }

    public function department(Request $request, WorkUnit $unit, OpdScope $scope)
    {
        $scope->authorizeUnit($unit->id);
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

        ActivityLog::record('structure', 'department_saved', 'Menyimpan subunit '.$data['name'], null, $unit->id);

        return to_route('admin.units.index', ['unit' => $unit->id])->with('success', 'Subunit berhasil disimpan.');
    }
}
