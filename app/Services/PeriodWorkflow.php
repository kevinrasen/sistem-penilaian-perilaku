<?php

namespace App\Services;

use App\Models\Assessment;
use App\Models\AssessmentPeriod;
use App\Models\WorkUnit;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PeriodWorkflow
{
    public function transition(AssessmentPeriod $period, string $status): void
    {
        DB::transaction(function () use ($period, $status) {
            WorkUnit::orderBy('id')->lockForUpdate()->get();
            $period->refresh();
            $allowed = ['draft' => ['open'], 'open' => ['closed'], 'closed' => ['open', 'archived'], 'archived' => []];
            if ($period->is_legacy || ! in_array($status, $allowed[$period->status], true)) {
                throw ValidationException::withMessages(['status' => 'Perubahan status periode tidak tersedia.']);
            }
            if ($status === 'open') {
                if (! $period->workUnit->is_active || AssessmentPeriod::where('work_unit_id', $period->work_unit_id)->where('status', 'open')->where('id', '!=', $period->id)->exists()) {
                    throw ValidationException::withMessages(['status' => 'OPD harus aktif dan tidak memiliki periode lain yang dibuka.']);
                }
                if ($period->ends_on->toDateString() < now('Asia/Jakarta')->toDateString()) {
                    throw ValidationException::withMessages(['status' => 'Tanggal selesai sudah berlalu.']);
                }
                $version = $period->version()->with(['questions', 'instrument'])->lockForUpdate()->firstOrFail();
                if ($version->questions->isEmpty() || ($period->status === 'draft' && ($version->status !== 'published' || ! $version->instrument->is_active || ($version->instrument->work_unit_id && $version->instrument->work_unit_id !== $period->work_unit_id)))) {
                    throw ValidationException::withMessages(['status' => 'Pilih versi instrumen terbit yang berlaku untuk OPD ini.']);
                }
                $users = $period->participants()->with(['role', 'department', 'workUnit'])->get();
                if ($users->contains(fn ($u) => ! $u->is_active || $u->work_unit_id !== $period->work_unit_id || ! in_array($u->role?->level, [1, 2, 3], true))) {
                    throw ValidationException::withMessages(['status' => 'Peserta harus aktif dan berasal dari OPD periode.']);
                }
                if ($period->status === 'draft') {
                    foreach ($users as $evaluator) {
                        foreach ($users as $evaluatee) {
                            if ($evaluator->canEvaluate($evaluatee)) {
                                $period->tasks()->create(['evaluator_id' => $evaluator->id, 'evaluatee_id' => $evaluatee->id,
                                    'evaluator_name' => $evaluator->name, 'evaluatee_name' => $evaluatee->name,
                                    'evaluator_department' => $evaluator->department?->name, 'evaluatee_department' => $evaluatee->department?->name,
                                    'evaluator_department_id' => $evaluator->department_id, 'evaluatee_department_id' => $evaluatee->department_id,
                                    'evaluator_level' => $evaluator->role->level, 'evaluatee_level' => $evaluatee->role->level]);
                            }
                        }
                    }
                    if (! $period->tasks()->exists()) {
                        throw ValidationException::withMessages(['status' => 'Peserta tidak menghasilkan pasangan penilaian yang sah.']);
                    }
                } else {
                    foreach ($period->tasks()->with(['evaluator.role', 'evaluatee.role'])->get() as $task) {
                        if (! $task->evaluator->canEvaluate($task->evaluatee) || $task->evaluator->role->level !== $task->evaluator_level || $task->evaluatee->role->level !== $task->evaluatee_level || $task->evaluator->department_id !== $task->evaluator_department_id || $task->evaluatee->department_id !== $task->evaluatee_department_id) {
                            throw ValidationException::withMessages(['status' => 'Struktur peserta berubah. Buat periode baru untuk mempertahankan riwayat tugas.']);
                        }
                    }
                }
            }
            $period->update(['status' => $status]);
        }, 3);
    }

    public function progress(AssessmentPeriod $period)
    {
        $reports = Assessment::where('assessment_period_id', $period->id)->get()->keyBy(fn ($r) => $r->evaluator_id.':'.$r->evaluatee_id);

        return $period->tasks()->with(['evaluator', 'evaluatee'])->orderBy('evaluator_name')->orderBy('evaluator_id')->get()->map(function ($task) use ($reports) {
            $task->setAttribute('completed', $reports->has($task->evaluator_id.':'.$task->evaluatee_id));

            return $task;
        });
    }
}
