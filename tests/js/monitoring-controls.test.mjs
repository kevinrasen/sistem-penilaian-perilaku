import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { runInNewContext } from 'node:vm';

const template = readFileSync(new URL('../../resources/views/admin/monitoring.blade.php', import.meta.url), 'utf8');
const script = template.match(/<script>([\s\S]*?)<\/script>/)[1];

function setup() {
    const events = new Map();
    const groups = [{ open: false }, { open: true }];
    const nodes = new Map();
    let submissions = 0;
    let printCalls = 0;
    for (const id of ['monitor-filters', 'unit', 'period', 'department', 'per_page', 'print-monitoring']) {
        nodes.set(id, { value: '', options: [], selectedOptions: [], listeners: new Map(), addEventListener(type, callback) { this.listeners.set(type, callback); } });
    }
    nodes.get('monitor-filters').requestSubmit = () => submissions++;
    runInNewContext(script, {
        document: { getElementById: id => nodes.get(id), querySelectorAll: () => groups },
        window: { addEventListener: (type, callback) => events.set(type, callback), print: () => printCalls++ },
    });
    return { events, groups, nodes, submissions: () => submissions, printCalls: () => printCalls };
}

test('print temporarily expands current-page evaluator details and restores their state', () => {
    const state = setup();
    state.nodes.get('print-monitoring').listeners.get('click')();
    assert.equal(state.printCalls(), 1);
    state.events.get('beforeprint')();
    assert.deepEqual(state.groups.map(group => group.open), [true, true]);
    state.events.get('afterprint')();
    assert.deepEqual(state.groups.map(group => group.open), [false, true]);
});

test('page size submits its associated filters and period changes clear stale department', () => {
    const state = setup();
    state.nodes.get('per_page').listeners.get('change')();
    state.nodes.get('department').value = '42';
    state.nodes.get('period').listeners.get('change')();
    assert.equal(state.submissions(), 2);
    assert.equal(state.nodes.get('department').value, '');
});

test('OPD selection hides other OPD periods and selects a valid period', () => {
    const state = setup();
    const periods = state.nodes.get('period');
    periods.options = [{ value: '101', dataset: { unit: '1' } }, { value: '201', dataset: { unit: '2' } }];
    periods.selectedOptions = [periods.options[0]];
    state.nodes.get('unit').value = '2';
    state.nodes.get('unit').listeners.get('change')();
    assert.equal(periods.options[0].hidden, true);
    assert.equal(periods.options[1].hidden, false);
    assert.equal(periods.value, '201');
    assert.equal(state.submissions(), 1);
});
