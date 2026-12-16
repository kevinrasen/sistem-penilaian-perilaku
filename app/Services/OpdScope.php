<?php

namespace App\Services;

use App\Models\AssessmentPeriod;
use App\Models\Department;
use App\Models\Instrument;
use App\Models\User;
use App\Models\WorkUnit;
use Illuminate\Http\Request;

class OpdScope
{
    public function unitId(Request $request): ?int
    {
        $request->validate(['unit' => 'nullable|integer|exists:work_units,id']);
        $actor = $request->user();
        if ($actor->isSuperAdmin()) {
            return $request->filled('unit') ? (int) $request->unit : null;
        }
        abort_unless($actor->work_unit_id && (! $request->filled('unit') || (int) $request->unit === $actor->work_unit_id), 403);

        return $actor->work_unit_id;
    }

    public function authorizeUnit(?int $id): void
    {
        abort_unless(auth()->user()->isSuperAdmin() || ($id && auth()->user()->work_unit_id === $id), 403);
    }

    /** Unit kerja yang dikunci untuk aktor; null berarti Super Admin (semua unit). */
    public function lockedUnitId(): ?int
    {
        $actor = auth()->user();

        return $actor->isSuperAdmin() ? null : $actor->work_unit_id;
    }

    public function authorizeEmployee(User $employee): void
    {
        $actor = auth()->user();
        abort_unless($actor->isSuperAdmin() || (! $employee->isSuperAdmin() && $actor->work_unit_id && $employee->work_unit_id === $actor->work_unit_id), 403);
    }

    public function authorizeInstrument(Instrument $instrument): void
    {
        abort_unless(auth()->user()->canManageInstrument($instrument), 403);
    }

    public function units()
    {
        return auth()->user()->isSuperAdmin() ? WorkUnit::orderBy('name')->get() : WorkUnit::whereKey(auth()->user()->work_unit_id)->get();
    }

    public function periods(?int $unit)
    {
        return AssessmentPeriod::with(['workUnit', 'version'])->when($unit, fn ($q) => $q->where('work_unit_id', $unit))->latest('id')->get();
    }

    public function departments(?int $unit)
    {
        return Department::when($unit, fn ($q) => $q->where('work_unit_id', $unit))->orderBy('name')->get();
    }

    public function selectedPeriod(Request $request, ?int $unit): ?AssessmentPeriod
    {
        $request->validate(['period' => 'nullable|integer|exists:assessment_periods,id']);
        if ($request->filled('period')) {
            $period = AssessmentPeriod::with(['version.questions', 'workUnit'])->findOrFail($request->period);
            $this->authorizeUnit($period->work_unit_id);
            abort_if($unit && $period->work_unit_id !== $unit, 422);

            return $period;
        }

        return AssessmentPeriod::current($unit) ?? AssessmentPeriod::with(['version.questions', 'workUnit'])->when($unit, fn ($q) => $q->where('work_unit_id', $unit))->where('status', '!=', 'draft')->latest('id')->first();
    }
}
