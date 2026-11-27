import test from 'node:test';
import assert from 'node:assert/strict';
import { bindAssessmentSubmission } from '../../public/js/assessment-submission.js';

function setup() {
    const events = {}, hostEvents = {}, attributes = {};
    const button = { disabled: false };
    const status = { textContent: '' };
    const form = { valid: true, checkValidity() { return this.valid; }, querySelector: () => button,
        addEventListener: (type, fn) => events[type] = fn, setAttribute: (name, value) => attributes[name] = value };
    bindAssessmentSubmission(form, status, { addEventListener: (type, fn) => hostEvents[type] = fn });
    const submit = () => { const event = { defaultPrevented: false, preventDefault() { this.defaultPrevented = true; } }; events.submit(event); return event; };
    return { button, status, form, attributes, hostEvents, submit, events };
}

test('valid submission shows pending status and blocks a repeat without clearing answers', () => {
    const state = setup();
    assert.equal(state.submit().defaultPrevented, false);
    assert.equal(state.button.disabled, true);
    assert.equal(state.attributes['aria-busy'], 'true');
    assert.match(state.status.textContent, /Mengirim/);
    assert.equal(state.submit().defaultPrevented, true);
});

test('invalid or cancelled submit does not lock the form; returning via browser restores it', () => {
    const state = setup();
    state.form.valid = false;
    assert.equal(state.submit().defaultPrevented, true);
    assert.equal(state.button.disabled, false);
    state.form.valid = true;
    state.events.submit({ defaultPrevented: true });
    assert.equal(state.button.disabled, false);
    state.submit();
    state.hostEvents.pageshow();
    assert.equal(state.button.disabled, false);
    assert.equal(state.attributes['aria-busy'], 'false');
    assert.equal(state.status.textContent, '');
    assert.equal(state.submit().defaultPrevented, false);
});
