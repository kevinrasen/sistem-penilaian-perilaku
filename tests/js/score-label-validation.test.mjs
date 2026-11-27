import test from 'node:test';
import assert from 'node:assert/strict';
import { validateScoreLabels } from '../../public/js/score-label-validation.js';

const field = value => ({ value, error: '', setCustomValidity(message) { this.error = message; } });

test('all duplicate labels clear when either conflicting value is corrected', () => {
    const a = field('1'), b = field('1');
    validateScoreLabels([a, b]);
    assert.ok(a.error && b.error);
    b.value = '2';
    validateScoreLabels([a, b]);
    assert.equal(a.error, '');
    assert.equal(b.error, '');
});

test('removing a conflicting label clears the remaining error; numeric equivalents conflict', () => {
    const a = field('0'), b = field('00');
    validateScoreLabels([a, b]);
    assert.ok(a.error);
    validateScoreLabels([a]);
    assert.equal(a.error, '');
    const negative = field('-1'), empty = field('');
    validateScoreLabels([a, negative, empty]);
    assert.equal(a.error, '');
    assert.equal(negative.error, '');
});
