import { matchesSearch, sortPeople } from './employee-list';

// Tab Per Pegawai: cari dan urutkan daftar tanpa memuat ulang halaman.
const list = document.getElementById('employee-list');
if (list) {
    const search = document.getElementById('employee-search');
    const sort = document.getElementById('employee-sort');
    const empty = document.getElementById('employee-list-empty');
    const count = document.getElementById('employee-list-count');
    const people = [...list.children].map(row => ({ row, name: row.dataset.name, average: Number(row.dataset.average), text: row.dataset.search }));
    const apply = () => {
        let shown = 0;
        for (const person of sortPeople(people, sort.value)) {
            person.row.hidden = !matchesSearch(person.text, search.value);
            if (!person.row.hidden) shown++;
            list.append(person.row);
        }
        empty.hidden = shown > 0;
        count.textContent = shown;
    };
    search.addEventListener('input', apply);
    sort.addEventListener('change', apply);
}
