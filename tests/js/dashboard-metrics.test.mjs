import test from 'node:test';
import assert from 'node:assert/strict';
import { employeeMetrics, rankEmployees, scalePosition, scoreBand, questionDistributions } from '../../resources/js/dashboard-metrics.js';

test('score colors preserve the exact 6 and 8 boundaries', () => {
    assert.deepEqual([1, 5, 5.9, 6, 7, 7.9, 8, 10].map(score => scoreBand(score)), [0, 0, 0, 1, 1, 1, 2, 2]);
});

test('custom scales preserve every integer bin and configured color boundaries', () => {
    const aspects = [{ id: 1, name: 'Etika' }];
    const employees = [{ id: 1, aspects: [{ id: 1, scores: [-2, 0, 0, 2, 3, 5, 1.5] }] }];
    const [row] = questionDistributions(employees, aspects, '', { min: -2, max: 3, low: 1 });
    assert.deepEqual(row.counts, [1, 0, 2, 0, 1, 1]);
    assert.equal(row.total, 5);
    assert.equal(row.lowCount, 3);
    assert.deepEqual([-2, 0, 1, 2, 3].map(score => scoreBand(score, 1, 2)), [0, 0, 1, 2, 2]);
});

test('question distributions count raw answers, filter employees, and handle no data', () => {
    const aspects = [{ id: 3, name: 'Komunikasi' }, { id: 5, name: 'Etika' }];
    const employees = [
        { id: 1, aspects: [{ id: 3, scores: [2, 2, 8] }, { id: 5, scores: [6, 8, 10] }] },
        { id: 2, aspects: [{ id: 3, scores: [6] }, { id: 5, scores: [7] }] },
    ];
    const [all] = questionDistributions(employees, aspects);
    assert.equal(all.total, 4);
    assert.equal(all.average, 4.5);
    assert.equal(all.lowCount, 2);
    assert.equal(all.counts[1], 2);
    assert.equal(all.counts[5], 1);
    assert.equal(questionDistributions(employees, aspects, '2')[0].average, 6);
    assert.equal(questionDistributions(employees, aspects, '2')[0].lowCount, 0);
    assert.equal(questionDistributions(employees, aspects, '999')[0].average, null);
    assert.equal(questionDistributions([], aspects)[0].total, 0);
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
