import test from 'node:test';
import assert from 'node:assert/strict';
import { employeeMetrics, rankEmployees, scalePosition, scoreBand } from '../../resources/js/dashboard-metrics.js';

test('score colors preserve the exact 6 and 8 boundaries', () => {
    assert.deepEqual([1, 5, 5.9, 6, 7, 7.9, 8, 10].map(score => scoreBand(score)), [0, 0, 0, 1, 1, 1, 2, 2]);
});

test('custom scales keep the configured color boundaries', () => {
    assert.deepEqual([-2, 0, 1, 2, 3].map(score => scoreBand(score, 1, 2)), [0, 0, 1, 2, 2]);
});

test('strictly below 6 uses one complete report as one evaluation', () => {
    const [employee] = employeeMetrics([{ id: 1, average: 6, scores: [5.9, 6, 6.1] }]);
    assert.equal(employee.lowCount, 1);
    assert.equal(employee.evaluatorCount, 3);
    assert.ok(Math.abs(employee.lowPercentage - 100 / 3) < 1e-10);
});

test('changing exploration threshold recalculates counts and excludes empty data', () => {
    const employees = [{ id: 1, scores: [5, 6, 7] }, { id: 2, scores: [] }];
    assert.equal(employeeMetrics(employees, 5).length, 1);
    assert.equal(employeeMetrics(employees, 5)[0].lowCount, 0);
    assert.equal(employeeMetrics(employees, 7)[0].lowCount, 2);
});

test('ranking puts the lowest average first and breaks ties by low reports then name', () => {
    const ranked = rankEmployees([
        { name: 'Citra', average: 7, lowCount: 0 },
        { name: 'Budi', average: 6, lowCount: 1 },
        { name: 'Andi', average: 6, lowCount: 1 },
        { name: 'Dewi', average: 6, lowCount: 3 },
    ]);
    assert.deepEqual(ranked.map(e => e.name), ['Dewi', 'Andi', 'Budi', 'Citra']);
});

test('bar position follows the instrument scale and is clamped', () => {
    const scale = { min: 1, max: 10 };
    assert.equal(scalePosition(1, scale), 0);
    assert.equal(scalePosition(5.5, scale), 50);
    assert.equal(scalePosition(12, scale), 100);
});
