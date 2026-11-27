<?php

namespace Tests\Unit;

use App\Models\InstrumentVersion;
use App\Services\VisualizationProfile;
use Tests\TestCase;

class VisualizationProfileTest extends TestCase
{
    private function build(array $selected, ?array $period = null): array
    {
        return (new VisualizationProfile)->build(collect($selected), collect($period ?? $selected),
            collect([(object) ['id' => 1, 'name' => 'Integritas'], (object) ['id' => 2, 'name' => 'Disiplin']]),
            new InstrumentVersion(['scale_min' => 1, 'scale_max' => 10, 'low_boundary' => 6, 'high_boundary' => 8]));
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
}
