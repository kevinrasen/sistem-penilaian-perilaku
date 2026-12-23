<?php

namespace Tests\Unit;

use App\Models\InstrumentVersion;
use App\Services\VisualizationProfile;
use Tests\TestCase;

class VisualizationProfileTest extends TestCase
{
    private function build(array $selected, ?array $period = null, bool $compare = false): array
    {
        return (new VisualizationProfile)->build(collect($selected), collect($period ?? $selected),
            collect([(object) ['id' => 1, 'name' => 'Integritas'], (object) ['id' => 2, 'name' => 'Disiplin']]),
            new InstrumentVersion(['scale_min' => 1, 'scale_max' => 10, 'low_boundary' => 6, 'high_boundary' => 8]), $compare);
    }

    public function test_compare_mode_ranks_aspects_by_difference_from_period(): void
    {
        // Pegawai: Integritas 9, Disiplin 7. Periode: Integritas 9.5, Disiplin 5.
        $selected = ['report_scores' => [8], 'recommendation_yes' => 0, 'excluded_count' => 0,
            'aspects' => [['id' => 1, 'scores' => [9]], ['id' => 2, 'scores' => [7]]]];
        $other = ['report_scores' => [6], 'recommendation_yes' => 0, 'excluded_count' => 0,
            'aspects' => [['id' => 1, 'scores' => [10]], ['id' => 2, 'scores' => [3]]]];

        $plain = $this->build([$selected], [$selected, $other]);
        $this->assertSame(['Integritas'], $plain['highest']);
        $this->assertFalse($plain['small_difference']);

        $compared = $this->build([$selected], [$selected, $other], true);
        $this->assertSame(['Disiplin'], $compared['highest']);
        $this->assertSame(['Integritas'], $compared['lowest']);
        $this->assertEquals(2, $compared['highest_detail'][0]['delta']);
        $this->assertEquals(-0.5, $compared['profile']['aspects'][0]['delta']);
        $this->assertEquals(9.5, $compared['profile']['aspects'][0]['benchmark']);
    }

    public function test_small_spread_is_flagged_and_answers_are_banded_by_instrument_boundaries(): void
    {
        $summary = ['report_scores' => [7], 'recommendation_yes' => 0, 'excluded_count' => 0,
            'aspects' => [['id' => 1, 'scores' => [5, 6, 8, 8]], ['id' => 2, 'scores' => [7, 7, 7, 6.6]]]];
        $result = $this->build([$summary]);
        $this->assertFalse($result['balanced']);
        $this->assertTrue($result['small_difference']);
        $this->assertSame(['low' => 1, 'middle' => 1, 'high' => 2], $result['profile']['aspects'][0]['bands']);
        $this->assertSame(['low' => 0, 'middle' => 4, 'high' => 0], $result['profile']['aspects'][1]['bands']);
    }

    private function summary(array $scores, int $yes = 0, int $excluded = 0): array
    {
        return ['report_scores' => $scores, 'recommendation_yes' => $yes, 'excluded_count' => $excluded,
            'aspects' => [['id' => 1, 'scores' => $scores], ['id' => 2, 'scores' => $scores]]];
    }

    public function test_reports_have_equal_weight_and_benchmark_is_independent_of_selection(): void
    {
        $first = $this->summary([8, 8], 1, 1);
        $second = $this->summary([2], 1);
        $result = $this->build([$first], [$first, $second]);
        $this->assertEquals(8, $result['profile']['average']);
        $this->assertEquals(6, $result['benchmark']['average']);
        $this->assertEquals(50, $result['profile']['recommendation_percentage']);
        $this->assertSame(2, $result['profile']['report_count']);
        $this->assertSame(1, $result['profile']['excluded_count']);
        $this->assertEquals(6, $result['benchmark']['aspects'][0]['average_score']);
        $other = $this->build([$second], [$first, $second]);
        $this->assertEquals($result['benchmark'], $other['benchmark']);
    }

    public function test_empty_scores_are_not_zero_and_do_not_generate_insights(): void
    {
        $result = $this->build([]);
        $this->assertNull($result['profile']['average']);
        $this->assertNull($result['profile']['recommendation_percentage']);
        $this->assertSame('unavailable', $result['profile']['category']);
        $this->assertNull($result['profile']['aspects'][0]['average_score']);
        $this->assertFalse($result['balanced']);
        $this->assertSame([], $result['highest']);
        $this->assertSame([], $result['lowest']);
    }

    public function test_equal_aspects_are_balanced_and_categories_use_unrounded_values(): void
    {
        $result = $this->build([$this->summary([5.999])]);
        $this->assertTrue($result['balanced']);
        $this->assertSame(['Integritas', 'Disiplin'], $result['highest']);
        $this->assertSame('low', $result['profile']['category']);
        $this->assertSame('middle', $this->build([$this->summary([6])])['profile']['category']);
        $this->assertSame('high', $this->build([$this->summary([8])])['profile']['category']);
    }

    public function test_departments_group_by_snapshot_and_count_categories_before_rounding(): void
    {
        $version = new \App\Models\InstrumentVersion(['scale_min' => 1, 'scale_max' => 10, 'low_boundary' => 6, 'high_boundary' => 8]);
        $summary = fn (?string $department, array $scores) => ['department_name' => $department, 'evaluator_count' => count($scores), 'report_scores' => $scores];
        $stats = (new VisualizationProfile)->departments(collect([
            $summary('E-Gov', [8, 9]), $summary('E-Gov', [5.99]), $summary('Statistik', [7]), $summary(null, [6]), $summary('IKP', []),
        ]), $version);

        $this->assertSame(['E-Gov', 'Statistik', VisualizationProfile::NO_DEPARTMENT], $stats->pluck('name')->all());
        $this->assertSame(['low' => 1, 'middle' => 0, 'high' => 1], $stats[0]['bands']);
        $this->assertSame(2, $stats[0]['employee_count']);
        $this->assertEqualsWithDelta((8 + 9 + 5.99) / 3, $stats[0]['average'], 0.0001);
        $this->assertSame(['low' => 0, 'middle' => 1, 'high' => 0], $stats[2]['bands']);
    }
}
