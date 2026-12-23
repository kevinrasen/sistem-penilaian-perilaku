import { employeeMetrics, rankEmployees, scalePosition } from './dashboard-metrics';

const RANKING_LIMIT = 10;
const source = document.getElementById('visualization-data');
if (source) {
    const { employees, scale, periodAverage } = JSON.parse(source.textContent);
    const fmt = new Intl.NumberFormat('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    const list = document.getElementById('employee-ranking');
    if (list) {
        const more = document.getElementById('employee-ranking-more');
        let showAll = false;
        const open = id => { const url = new URL(source.dataset.summaryUrl); url.searchParams.set('employee', id); window.location.assign(url); };
        const row = e => {
            const li = document.createElement('li'), name = document.createElement('button'), track = document.createElement('span'), bar = document.createElement('span'), value = document.createElement('span');
            li.className = 'employee-ranking-row'; li.dataset.employeeId = e.id;
            name.type = 'button'; name.className = 'employee-ranking-name'; name.textContent = e.name; name.addEventListener('click', () => open(e.id));
            track.className = 'employee-ranking-track';
            track.setAttribute('aria-hidden', 'true');
            bar.className = 'employee-ranking-bar'; bar.style.width = scalePosition(e.average, scale) + '%';
            track.append(bar);
            if (periodAverage !== null) { const mark = document.createElement('span'); mark.className = 'employee-ranking-mark'; mark.style.left = scalePosition(periodAverage, scale) + '%'; track.append(mark); }
            value.className = 'employee-ranking-value'; value.textContent = fmt.format(e.average);
            li.title = `${e.name}: rata-rata ${fmt.format(e.average)} dari ${e.evaluatorCount} laporan`;
            li.append(name, track, value);
            return li;
        };
        const update = () => {
            const ranked = rankEmployees(employeeMetrics(employees, scale.low));
            const visible = showAll ? ranked : ranked.slice(0, RANKING_LIMIT);
            list.replaceChildren(...visible.map(row));
            document.getElementById('chart-empty').hidden = ranked.length > 0;
            more.hidden = ranked.length <= RANKING_LIMIT;
            more.textContent = showAll ? `Tampilkan ${RANKING_LIMIT} terendah saja` : `Tampilkan semua (${ranked.length} pegawai)`;
        };
        more.addEventListener('click', () => { showAll = !showAll; update(); });
        update();
    }
}
