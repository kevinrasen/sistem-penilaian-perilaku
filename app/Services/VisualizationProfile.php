<?php

namespace App\Services;

use App\Models\InstrumentVersion;
use Illuminate\Support\Collection;

class VisualizationProfile
{
    public function build(Collection $summaries, Collection $periodSummaries, Collection $aspects, InstrumentVersion $version): array
    {
        $profile = $this->aggregate($summaries, $aspects, $version);
        $benchmark = $this->aggregate($periodSummaries, $aspects, $version);
        $scored = $profile['aspects']->whereNotNull('average_score');
        $lowest = $scored->min('average_score');
        $highest = $scored->max('average_score');

        return ['profile' => $profile, 'benchmark' => $benchmark,
            'highest' => $scored->where('average_score', $highest)->pluck('name')->all(),
            'lowest' => $scored->where('average_score', $lowest)->pluck('name')->all(),
            'balanced' => $scored->isNotEmpty() && $lowest === $highest];
    }

    private function aggregate(Collection $summaries, Collection $aspects, InstrumentVersion $version): array
    {
        $reports = $summaries->flatMap(fn ($summary) => $summary['report_scores']);
        $average = $reports->isEmpty() ? null : $reports->avg();
        $yes = $summaries->sum('recommendation_yes');

        return ['average' => $average, 'category' => $this->category($average, $version),
            'report_count' => $reports->count(), 'excluded_count' => $summaries->sum('excluded_count'),
            'recommendation_yes' => $yes,
            'recommendation_percentage' => $reports->isEmpty() ? null : $yes / $reports->count() * 100,
            'aspects' => $aspects->map(function ($aspect) use ($summaries, $version) {
                $scores = $summaries->flatMap(fn ($summary) => collect($summary['aspects'])->firstWhere('id', $aspect->id)['scores'] ?? []);
                $average = $scores->isEmpty() ? null : $scores->avg();

                return ['id' => $aspect->id, 'name' => $aspect->name, 'count' => $scores->count(),
                    'average_score' => $average, 'category' => $this->category($average, $version)];
            })->values()];
    }

    private function category(?float $score, InstrumentVersion $version): string
    {
        return $score === null ? 'unavailable' : ($score < $version->low_boundary ? 'low' : ($score < $version->high_boundary ? 'middle' : 'high'));
    }
}
