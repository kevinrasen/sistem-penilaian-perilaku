import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { runInNewContext } from 'node:vm';

test('changing report period clears stale employee/department and uses the new scale threshold', () => {
    const template = readFileSync(new URL('../../resources/views/admin/partials/report-filters.blade.php', import.meta.url), 'utf8');
    const script = template.match(/<script>([\s\S]*?)<\/script>/)[1];
    const listeners = {};
    const employee = { value: '4' }, department = { value: '2' }, threshold = { value: '8', disabled: false };
    let submitted = false;
    const period = { addEventListener: (name, callback) => listeners[name] = callback };
    const form = { querySelector: selector => ({ '[name="employee"]': employee, '[name="threshold"]': threshold })[selector], requestSubmit: () => submitted = true };
    runInNewContext(script, { document: {
        querySelector: () => form,
        getElementById: id => ({ 'report-period': period, 'report-department': department })[id] ?? null,
    } });
    listeners.change();
    assert.equal(employee.value, '');
    assert.equal(department.value, '');
    assert.equal(threshold.disabled, true);
    assert.equal(submitted, true);
});
