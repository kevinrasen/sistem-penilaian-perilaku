<?php

namespace Tests\Unit;

use App\Models\InstrumentVersion;
use App\Services\AssessmentInsights;
use Tests\TestCase;

class AssessmentInsightsTest extends TestCase
{
    private function insight(array $scores, ?int $expected = 1, bool $closed = true): array
    {
        return (new AssessmentInsights)->forEmployee([
            'report_scores' => $scores, 'evaluator_count' => count($scores), 'excluded_count' => 0,
            'aspects' => [['name' => 'Integritas', 'scores' => $scores]],
        ], new InstrumentVersion(['scale_min' => 1, 'scale_max' => 10, 'low_boundary' => 6, 'high_boundary' => 8]), $expected, $closed);
    }

    public function test_categories_use_raw_values_and_inclusive_lower_boundaries(): void
    {
        $this->assertSame('low', $this->insight([5.999])['category']);
        $this->assertSame('middle', $this->insight([6])['category']);
        $this->assertSame('middle', $this->insight([7.999])['category']);
        $this->assertSame('high', $this->insight([8])['category']);
        $this->assertSame('high', $this->insight([10])['category']);
    }

    public function test_missing_data_is_not_low_and_incomplete_or_open_results_are_provisional(): void
    {
        $this->assertSame('unavailable', $this->insight([])['category']);
        $this->assertTrue($this->insight([8], 2)['provisional']);
        $this->assertTrue($this->insight([8], 1, false)['provisional']);
        $this->assertTrue($this->insight([8], null)['provisional']);
        $this->assertFalse($this->insight([8])['provisional']);
        $this->assertTrue($this->insight([8])['balanced']);
    }

    public function test_dynamic_scale_ties_and_invalid_report_warning(): void
    {
        $result = (new AssessmentInsights)->forEmployee([
            'report_scores' => [3], 'evaluator_count' => 1, 'excluded_count' => 1,
            'aspects' => [['name' => 'A', 'scores' => [2]], ['name' => 'B', 'scores' => [2]], ['name' => 'C', 'scores' => [5]]],
        ], new InstrumentVersion(['scale_min' => 1, 'scale_max' => 5, 'low_boundary' => 3, 'high_boundary' => 4]), 1, true);
        $this->assertSame('middle', $result['category']);
        $this->assertSame(['A', 'B'], $result['lowest']);
        $this->assertSame(['C'], $result['highest']);
        $this->assertTrue($result['provisional']);
        $this->assertFalse($result['balanced']);
    }
}
