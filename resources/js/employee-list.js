// Urutan dan pencarian daftar pegawai di tab Per Pegawai (Visualisasi Penilaian).
const collator = new Intl.Collator('id', { sensitivity: 'base' });

export function sortPeople(people, mode = 'high') {
    const byName = (a, b) => collator.compare(a.name, b.name);
    const compare = {
        low: (a, b) => a.average - b.average || byName(a, b),
        high: (a, b) => b.average - a.average || byName(a, b),
        name: byName,
    }[mode] ?? ((a, b) => b.average - a.average || byName(a, b));

    return [...people].sort(compare);
}

export function matchesSearch(text, term) {
    const query = term.trim().toLowerCase();
    return query === '' || text.toLowerCase().includes(query);
}
