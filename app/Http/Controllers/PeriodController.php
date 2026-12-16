<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\AssessmentPeriod;
use App\Models\InstrumentVersion;
use App\Models\User;
use App\Models\WorkUnit;
use App\Services\OpdScope;
use App\Services\PeriodWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PeriodController extends Controller
{
    public function __construct(private OpdScope $scope) {}

    public function index(Request $request)
    {
        $unit = $this->scope->unitId($request);
        $periods = AssessmentPeriod::with(['workUnit', 'version'])->withCount(['participants', 'assessments', 'tasks'])
            ->when($unit, fn ($query, $id) => $query->where('work_unit_id', $id))
            ->orderByRaw("CASE status WHEN 'open' THEN 0 WHEN 'draft' THEN 1 WHEN 'closed' THEN 2 ELSE 3 END")
            ->latest('id')->paginate(15)->withQueryString();
        $completedCounts = \App\Models\Assessment::whereIn('assessment_period_id', $periods->pluck('id'))
            ->whereHas('period.tasks', fn ($tasks) => $tasks->whereColumn('assessment_tasks.evaluator_id', 'assessments.evaluator_id')->whereColumn('assessment_tasks.evaluatee_id', 'assessments.evaluatee_id'))
            ->selectRaw('assessment_period_id, count(*) as completed')->groupBy('assessment_period_id')->pluck('completed', 'assessment_period_id');

        return view('admin.periods.index', ['periods' => $periods, 'completedCounts' => $completedCounts, 'units' => $this->scope->units()]);
    }

    public function create()
    {
        return $this->form(new AssessmentPeriod);
    }

    public function edit(AssessmentPeriod $period)
    {
        $this->scope->authorizeUnit($period->work_unit_id);
        abort_if($period->is_legacy || $period->status === 'archived', 403);

        if ($period->status !== 'draft') {
            return view('admin.periods.schedule', compact('period'));
        }

        return $this->form($period);
    }

    private function form(AssessmentPeriod $period)
    {
        $locked = $this->scope->lockedUnitId();

        return view('admin.periods.form', ['period' => $period, 'selected' => $period->participants()->pluck('users.id')->all(),
            'units' => WorkUnit::where('is_active', true)->when($locked, fn ($q, $id) => $q->whereKey($id))->orderBy('name')->get(),
            'versions' => InstrumentVersion::with(['instrument', 'questions'])->where('status', 'published')->whereHas('instrument', fn ($q) => $q->where('is_active', true)->when($locked, fn ($q, $id) => $q->where(fn ($q) => $q->whereNull('work_unit_id')->orWhere('work_unit_id', $id))))->get(),
            'employees' => User::with(['role', 'department', 'workUnit'])->where('is_active', true)->when($locked, fn ($q, $id) => $q->where('work_unit_id', $id))->whereHas('role', fn ($q) => $q->whereIn('level', [1, 2, 3]))->orderBy('work_unit_id')->orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        return $this->save($request, new AssessmentPeriod);
    }

    public function update(Request $request, AssessmentPeriod $period)
    {
        $this->scope->authorizeUnit($period->work_unit_id);
        if ($period->status !== 'draft') {
            return $this->updateSchedule($request, $period);
        }

        return $this->save($request, $period);
    }

    private function updateSchedule(Request $request, AssessmentPeriod $period)
    {
        abort_if($period->is_legacy || $period->status === 'archived', 403);
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'starts_on' => 'required|date_format:Y-m-d',
            'ends_on' => 'required|date_format:Y-m-d|after_or_equal:starts_on',
            'work_unit_id' => 'prohibited', 'instrument_version_id' => 'prohibited',
            'participants' => 'prohibited', 'status' => 'prohibited',
        ]);

        DB::transaction(function () use ($period, $data) {
            // Use the same lock order as submission and period transitions.
            WorkUnit::orderBy('id')->lockForUpdate()->get();
            $locked = AssessmentPeriod::whereKey($period->id)->lockForUpdate()->firstOrFail();
            abort_unless(! $locked->is_legacy && in_array($locked->status, ['open', 'closed'], true), 403);
            $reportDates = $locked->assessments()->get(['created_at'])->map(fn ($report) => $report->created_at->timezone('Asia/Jakarta')->toDateString());
            if ($reportDates->isNotEmpty() && ($data['starts_on'] > $reportDates->min() || $data['ends_on'] < $reportDates->max())) {
                throw ValidationException::withMessages(['starts_on' => 'Jadwal harus tetap mencakup tanggal seluruh laporan yang sudah masuk (WIB).']);
            }
            if ($locked->status === 'open' && $data['ends_on'] < now('Asia/Jakarta')->toDateString()) {
                throw ValidationException::withMessages(['ends_on' => 'Tanggal selesai periode terbuka tidak boleh sebelum hari ini. Tutup periode untuk menghentikan penilaian.']);
            }
            $locked->update($data);
        }, 3);

        ActivityLog::record('period', 'rescheduled', 'Mengubah jadwal periode '.$data['name'], $period, $period->work_unit_id);

        return to_route('admin.periods.index')->with('success', 'Nama dan jadwal periode berhasil diperbarui. Status dan laporan tetap dipertahankan.');
    }

    private function save(Request $request, AssessmentPeriod $period)
    {
        if ($period->exists) {
            abort_unless($period->status === 'draft' && ! $period->is_legacy, 403);
        }
        $data = $request->validate(['name' => 'required|string|max:120', 'work_unit_id' => 'required|exists:work_units,id', 'instrument_version_id' => 'required|exists:instrument_versions,id', 'starts_on' => 'required|date_format:Y-m-d', 'ends_on' => 'required|date_format:Y-m-d|after_or_equal:starts_on', 'participants' => 'required|array|min:2', 'participants.*' => 'integer|distinct|exists:users,id']);
        $this->scope->authorizeUnit((int) $data['work_unit_id']);
        DB::transaction(function () use ($period, $data) {
            WorkUnit::orderBy('id')->lockForUpdate()->get();
            if ($period->exists) {
                $period->refresh();
                abort_unless($period->status === 'draft' && ! $period->is_legacy, 403);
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

        ActivityLog::record('period', 'saved', 'Menyimpan draft periode '.$data['name'], $period, (int) $data['work_unit_id']);

        return to_route('admin.periods.index')->with('success', 'Draft periode berhasil disimpan.');
    }

    public function transition(Request $request, AssessmentPeriod $period, PeriodWorkflow $workflow)
    {
        $this->scope->authorizeUnit($period->work_unit_id);
        $data = $request->validate(['status' => 'required|in:open,closed,archived']);
        $workflow->transition($period, $data['status']);
        ActivityLog::record('period', 'status', 'Mengubah status periode '.$period->name.' menjadi '.$period->fresh()->status_label, $period, $period->work_unit_id);

        return to_route('admin.periods.index')->with('success','Status periode berhasil diperbarui.');
    }
}
