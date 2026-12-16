<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\AssessmentPeriod;
use App\Services\OpdScope;
use App\Services\PeriodWorkflow;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class MonitoringController extends Controller
{
    public function index(Request $request, PeriodWorkflow $workflow, OpdScope $scope)
    {
        $request->validate(['status' => 'nullable|in:pending,completed', 'q' => 'nullable|string|max:100', 'department' => 'nullable|integer|exists:departments,id', 'level' => 'nullable|in:1,2,3', 'per_page' => 'nullable|in:10,25,50,100', 'page' => 'nullable|integer|min:1']);
        $unit = $scope->unitId($request);
        $periods = $scope->periods($unit);
        $period = $scope->selectedPeriod($request, $unit);
        $departments = $scope->departments($period?->work_unit_id ?? $unit);
        $units = $scope->units();
        if ($request->filled('department')) {
            abort_unless($departments->contains('id', (int) $request->department), 403);
        }
        $allTasks = $period ? $workflow->progress($period) : collect();
        $scopedTasks = $allTasks->filter(fn ($t) => (! $request->filled('department') || $t->evaluator_department_id == (int) $request->department) && (! $request->filled('level') || $t->evaluator_level == (int) $request->level));
        $filtered = $scopedTasks->filter(fn ($t) => (! $request->filled('status') || $t->completed === ($request->status === 'completed')) && (! $request->filled('q') || mb_stripos($t->evaluator_name.' '.$t->evaluatee_name, $request->q) !== false));
        $groups = $filtered->groupBy('evaluator_id')->map(fn ($tasks, $id) => ['id' => $id, 'name' => $tasks->first()->evaluator_name, 'department' => $tasks->first()->evaluator_department, 'level' => $tasks->first()->evaluator_level, 'tasks' => $tasks, 'all' => $scopedTasks->where('evaluator_id', $id)])->values();
        $perPage = (int) $request->input('per_page', 10);
        $page = (int) $request->input('page', 1);
        $groups = new LengthAwarePaginator($groups->slice(($page - 1) * $perPage, $perPage)->values(), $groups->count(), $perPage, $page, ['path' => $request->url(), 'query' => $request->query()]);

        return view('admin.monitoring', compact('periods', 'period', 'allTasks', 'scopedTasks', 'groups', 'departments', 'units'));
    }

    public function remind(Request $request, AssessmentPeriod $period, PeriodWorkflow $workflow, OpdScope $scope)
    {
        $scope->authorizeUnit($period->work_unit_id);
        DB::transaction(function () use ($period, $workflow) {
            $period = AssessmentPeriod::whereKey($period->id)->lockForUpdate()->firstOrFail();
            abort_unless($period->acceptsSubmissions(), 422);
            $ids = $workflow->progress($period)->filter(fn ($t) => ! $t->completed && $t->evaluator->is_active && $t->evaluatee->is_active)->pluck('id');
            $period->tasks()->whereIn('id', $ids)->update(['reminded_at' => now()]);
        });

        ActivityLog::record('period', 'reminded', 'Mengirim pengingat periode '.$period->name, $period, $period->work_unit_id);

        return to_route('admin.monitoring', ['unit' => $period->work_unit_id, 'period' => $period->id])->with('success','Pengingat ditampilkan pada dashboard penilai yang belum selesai.');
    }
}
