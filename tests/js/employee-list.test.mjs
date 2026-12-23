import test from 'node:test';
import assert from 'node:assert/strict';
import { matchesSearch, sortPeople } from '../../resources/js/employee-list.js';

const people = [
    { name: 'Wulan', average: 6.5 },
    { name: 'andi', average: 7.2 },
    { name: 'Budi', average: 6.5 },
];

test('sorts by lowest, highest and name, breaking ties by name', () => {
    assert.deepEqual(sortPeople(people, 'low').map(p => p.name), ['Budi', 'Wulan', 'andi']);
    assert.deepEqual(sortPeople(people, 'high').map(p => p.name), ['andi', 'Budi', 'Wulan']);
    assert.deepEqual(sortPeople(people, 'name').map(p => p.name), ['andi', 'Budi', 'Wulan']);
    assert.deepEqual(sortPeople(people).map(p => p.name), ['andi', 'Budi', 'Wulan'], 'default is highest first');
    assert.deepEqual(sortPeople(people, 'unknown').map(p => p.name), ['andi', 'Budi', 'Wulan']);
    assert.equal(people[0].name, 'Wulan', 'input is not mutated');
});

test('search ignores case and surrounding spaces and matches the department too', () => {
    assert.equal(matchesSearch('andi firmansyah bidang e-government', '  E-GOV '), true);
    assert.equal(matchesSearch('andi firmansyah', 'budi'), false);
    assert.equal(matchesSearch('siapa saja', ''), true);
});
