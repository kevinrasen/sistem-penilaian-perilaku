<?php

namespace App\Http\Controllers;

use App\Models\AssessmentPeriod;
use App\Models\InstrumentVersion;
use App\Models\User;
use App\Models\WorkUnit;
use App\Services\PeriodWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PeriodController extends Controller
{
    public function index()
    {
        return view('admin.periods.index', ['periods' => AssessmentPeriod::with(['workUnit', 'version'])->withCount(['participants', 'assessments'])->latest('id')->paginate(15)]);
    }

    public function create()
    {
        return $this->form(new AssessmentPeriod);
    }

    public function edit(AssessmentPeriod $period)
    {
        abort_unless($period->status === 'draft', 403);

        return $this->form($period);
    }

    private function form(AssessmentPeriod $period)
    {
        return view('admin.periods.form', ['period' => $period, 'selected' => $period->participants()->pluck('users.id')->all(),
            'units' => WorkUnit::where('is_active', true)->orderBy('name')->get(),
            'versions' => InstrumentVersion::with(['instrument', 'questions'])->where('status', 'published')->whereHas('instrument', fn ($q) => $q->where('is_active', true))->get(),
            'employees' => User::with(['role', 'department', 'workUnit'])->where('is_active', true)->whereHas('role', fn ($q) => $q->whereIn('level', [1, 2, 3]))->orderBy('work_unit_id')->orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        return $this->save($request, new AssessmentPeriod);
    }

    public function update(Request $request, AssessmentPeriod $period)
    {
        return $this->save($request, $period);
    }

    private function save(Request $request, AssessmentPeriod $period)
    {
        if ($period->exists) {
            abort_unless($period->status === 'draft', 403);
        }
        $data = $request->validate(['name' => 'required|string|max:120', 'work_unit_id' => 'required|exists:work_units,id', 'instrument_version_id' => 'required|exists:instrument_versions,id', 'starts_on' => 'required|date_format:Y-m-d', 'ends_on' => 'required|date_format:Y-m-d|after_or_equal:starts_on', 'participants' => 'required|array|min:2', 'participants.*' => 'integer|distinct|exists:users,id']);
        DB::transaction(function () use ($period, $data) {
            WorkUnit::orderBy('id')->lockForUpdate()->get();
            if ($period->exists) {
                $period->refresh();
                abort_unless($period->status === 'draft', 403);
            }
            $unit = WorkUnit::findOrFail($data['work_unit_id']);
            $version = InstrumentVersion::with('instrument')->findOrFail($data['instrument_version_id']);
            if (! $unit->is_active || $version->status !== 'published' || ! $version->instrument->is_active || ($version->instrument->work_unit_id && $version->instrument->work_unit_id !== $unit->id)) {
                throw ValidationException::withMessages(['instrument_version_id' => 'Instrumen atau OPD tidak tersedia untuk periode ini.']);
            }
            $count = User::whereIn('id', $data['participants'])->where('work_unit_id', $unit->id)->where('is_active', true)->whereHas('role', fn ($q) => $q->whereIn('level', [1, 2, 3]))->count();
            if ($count !== count($data['participants'])) {
                throw ValidationException::withMessages(['participants' => 'Peserta harus aktif dan berasal dari OPD terpilih.']);
            }
            $period->fill(collect($data)->except('participants')->all())->save();
            $period->participants()->sync($data['participants']);
        }, 3);

        return to_route('admin.periods.index')->with('success', 'Draft periode berhasil disimpan.');
    }

    public function transition(Request $request, AssessmentPeriod $period, PeriodWorkflow $workflow)
    {
        $data = $request->validate(['status' => 'required|in:open,closed,archived']);
        $workflow->transition($period, $data['status']);

        return to_route('admin.periods.index')->with('success','Status periode berhasil diperbarui.');
    }
}
