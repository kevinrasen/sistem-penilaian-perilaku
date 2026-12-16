<?php

namespace App\Services;

use App\Models\InstrumentVersion;
use Illuminate\Support\Collection;

class VisualizationProfile
{
    /** Selisih antaraspek di bawah nilai ini dianggap kecil, agar insight tidak membesar-besarkan perbedaan. */
    public const SMALL_DIFFERENCE = 0.5;

    /**
     * @param  bool  $compare  true bila profil adalah subset (pegawai/bidang) yang dibandingkan dengan seluruh periode.
     */
    public function build(Collection $summaries, Collection $periodSummaries, Collection $aspects, InstrumentVersion $version, bool $compare = false): array
    {
        $profile = $this->aggregate($summaries, $aspects, $version);
        $benchmark = $this->aggregate($periodSummaries, $aspects, $version);
        $benchmarkById = $benchmark['aspects']->keyBy('id');
        $profile['aspects'] = $profile['aspects']->map(function ($aspect) use ($benchmarkById) {
            $reference = $benchmarkById->get($aspect['id'])['average_score'] ?? null;

            return [...$aspect, 'benchmark' => $reference,
                'delta' => $aspect['average_score'] === null || $reference === null ? null : $aspect['average_score'] - $reference];
        })->values();

        // Mode pembanding: kekuatan/prioritas dinilai dari selisih terhadap periode; selain itu dari rata-rata.
        $metric = $compare ? 'delta' : 'average_score';
        $scored = $profile['aspects']->whereNotNull($metric);
        $lowest = $scored->min($metric);
        $highest = $scored->max($metric);
        $pick = fn ($value) => $scored->where($metric, $value)->values();

        return ['profile' => $profile, 'benchmark' => $benchmark, 'compare' => $compare,
            'highest' => $pick($highest)->pluck('name')->all(),
            'lowest' => $pick($lowest)->pluck('name')->all(),
            'highest_detail' => $pick($highest)->all(),
            'lowest_detail' => $pick($lowest)->all(),
            'balanced' => $scored->isNotEmpty() && $lowest === $highest,
            'small_difference' => $scored->isNotEmpty() && $highest - $lowest < self::SMALL_DIFFERENCE,
            'spread' => $scored->isEmpty() ? null : $highest - $lowest];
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

                $bands = ['low' => 0, 'middle' => 0, 'high' => 0];
                foreach ($scores as $score) {
                    $bands[$this->category((float) $score, $version)]++;
                }

                return ['id' => $aspect->id, 'name' => $aspect->name, 'count' => $scores->count(),
                    'average_score' => $average, 'category' => $this->category($average, $version), 'bands' => $bands];
            })->values()];
    }

    private function category(?float $score, InstrumentVersion $version): string
    {
        return $score === null ? 'unavailable' : ($score < $version->low_boundary ? 'low' : ($score < $version->high_boundary ? 'middle' : 'high'));
    }
}
