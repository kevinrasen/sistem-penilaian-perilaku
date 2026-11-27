<?php

namespace App\Services;

use App\Models\InstrumentVersion;

class AssessmentInsights
{
    public function forEmployee(array $summary, InstrumentVersion $version, ?int $expected, bool $closed): array
    {
        $scores = collect($summary['report_scores']);
        $mean = $scores->isEmpty() ? null : $scores->avg();
        $category = $this->category($mean, $version);
        $aspects = collect($summary['aspects'])->filter(fn ($aspect) => count($aspect['scores']) > 0)
            ->map(fn ($aspect) => [...$aspect, 'raw_mean' => array_sum($aspect['scores']) / count($aspect['scores'])]);
        $lowest = $aspects->min('raw_mean');
        $highest = $aspects->max('raw_mean');
        $balanced = $aspects->isNotEmpty() && $lowest === $highest;
        $focus = $balanced ? 'seluruh aspek' : 'aspek dengan skor terendah';
        $complete = $expected !== null && $expected > 0 && $summary['evaluator_count'] === $expected && $summary['excluded_count'] === 0;

        return [
            'category' => $category,
            'expected' => $expected,
            'provisional' => ! $closed || ! $complete,
            'lowest' => $aspects->where('raw_mean', $lowest)->pluck('name')->all(),
            'highest' => $aspects->where('raw_mean', $highest)->pluck('name')->all(),
            'balanced' => $balanced,
            'action' => match ($category) {
                'low' => 'Prioritaskan dialog umpan balik dan rencana pengembangan pada '.$focus.'. Verifikasi contoh perilaku bersama atasan dan pegawai.',
                'middle' => 'Tinjau '.$focus.' bersama pegawai, sepakati sasaran pengembangan, dan pantau pada periode berikutnya.',
                'high' => 'Pertahankan perilaku yang mendapat umpan balik positif dan bahas peluang pengembangan bersama atasan.',
                default => 'Lengkapi laporan yang valid sebelum menyusun kesimpulan.',
            },
        ];
    }

    private function category(?float $mean, InstrumentVersion $version): string
    {
        if ($mean === null) {
            return 'unavailable';
        }

        return $mean < $version->low_boundary ? 'low' : ($mean < $version->high_boundary ? 'middle' : 'high');
    }
}
