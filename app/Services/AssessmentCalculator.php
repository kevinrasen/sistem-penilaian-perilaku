<?php

namespace App\Services;

use App\Models\Assessment;
use App\Models\InstrumentVersion;
use Illuminate\Support\Collection;

class AssessmentCalculator
{
    public function summarize(Collection $assessments, Collection $aspects, ?InstrumentVersion $version = null): Collection
    {
        $ids = $aspects->pluck('id')->sort()->values()->all();
        $min = $version?->scale_min ?? 1;
        $max = $version?->scale_max ?? 10;
        $multiplier = $version ? $version->conversion_multiplier : 10;

        return $assessments->groupBy('evaluatee_id')->map(function (Collection $reports) use ($aspects, $ids, $min, $max, $multiplier) {
            $valid = $reports->filter(fn (Assessment $report) => count($ids) > 0 && $report->details->pluck('aspect_id')->sort()->values()->all() === $ids && $report->details->every(fn ($d) => $d->score >= $min && $d->score <= $max));
            $n = $valid->count();
            $details = $valid->flatMap(fn ($r) => $r->details);
            $average = $n ? $details->sum('score') / ($n * count($ids)) : null;
            $employee = clone $reports->first()->evaluatee;
            $employee->name = $reports->first()->evaluatee_name ?? $employee->name;

            return ['employee' => $employee, 'department_name' => $reports->first()->department_name,
                'evaluator_count' => $n, 'excluded_count' => $reports->count() - $n,
                'average_score' => $average === null ? null : round($average, 2),
                'final_score' => $average === null || $multiplier === null ? null : round($average * $multiplier, 2),
                'report_scores' => $valid->map(fn ($r) => $r->details->sum('score') / count($ids))->values()->all(),
                'recommendation_yes' => $valid->where('recommendation_status', true)->count(),
                'recommendation_no' => $valid->where('recommendation_status', false)->count(),
                'aspects' => $aspects->map(fn ($a) => ['id' => $a->id, 'name' => $a->name,
                    'scores' => $details->where('aspect_id', $a->id)->pluck('score')->values()->all(),
                    'average_score' => $n ? round($details->where('aspect_id', $a->id)->sum('score') / $n, 2) : null])];
        })->sortBy(fn ($s) => $s['employee']->name)->values();
    }
}
