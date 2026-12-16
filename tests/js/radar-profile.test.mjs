import test from 'node:test';
import assert from 'node:assert/strict';
import { radarConfiguration } from '../../resources/js/radar-profile.js';

const aspects = [1, 2, 3].map(id => ({ id, name: `Aspek ${id}`, average_score: id + 1 }));
const profile = { label: 'Pegawai terpilih', aspects };
const benchmark = { aspects: [...aspects].reverse().map(item => ({ ...item, average_score: 6 - item.id })) };
const scale = { min: 1, max: 5 };

test('radar follows instrument range and has a dashed period benchmark aligned by ID', () => {
    const config = radarConfiguration(profile, benchmark, scale);
    assert.equal(config.type, 'radar');
    assert.equal(config.options.scales.r.min, 1);
    assert.equal(config.options.scales.r.max, 5);
    assert.deepEqual(config.data.datasets[0].data, [2, 3, 4]);
    assert.deepEqual(config.data.datasets[1].data, [5, 4, 3]);
    assert.deepEqual(config.data.datasets[1].borderDash, [6, 5]);
});

test('one or two aspects use bars rather than a misleading radar', () => {
    for (const count of [1, 2]) {
        const config = radarConfiguration({ ...profile, aspects: aspects.slice(0, count) }, benchmark, scale);
        assert.equal(config.type, 'bar');
        assert.deepEqual(config.options.scales.y, { min: 1, max: 5 });
    }
});

test('missing scores stay null and label truncation does not change source data', () => {
    const config = radarConfiguration({ ...profile, aspects: [{ ...aspects[0], average_score: null }, ...aspects.slice(1)] }, { aspects: [] }, scale);
    assert.equal(config.data.datasets[0].data[0], null);
    assert.deepEqual(config.data.datasets[1].data, [null, null, null]);
    assert.equal(config.options.scales.r.pointLabels.callback('A'.repeat(50)), 'A'.repeat(29) + '...');
});

test('compact mode replaces the radar with horizontal bars on the instrument scale', () => {
    const config = radarConfiguration(profile, benchmark, scale, { compact: true });
    assert.equal(config.type, 'bar');
    assert.equal(config.options.indexAxis, 'y');
    assert.equal(config.options.scales.x.min, 1);
    assert.equal(config.options.scales.x.max, 5);
    assert.deepEqual(config.data.datasets[0].data, [2, 3, 4]);
});
