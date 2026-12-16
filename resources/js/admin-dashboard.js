import Chart from 'chart.js/auto';
import { employeeMetrics, questionDistributions, rankEmployees, scalePosition } from './dashboard-metrics';
import { radarConfiguration } from './radar-profile';

const RANKING_LIMIT = 10;
const source = document.getElementById('visualization-data');
if (source) {
    const { employees, aspects, scale, radarProfile, radarBenchmark, periodAverage } = JSON.parse(source.textContent);
    const fmt = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 });

    // Radar hanya untuk profil satu pegawai; layar sempit memakai batang horizontal.
    const radar = document.getElementById('employee-radar-chart');
    if (radar && radarProfile?.report_count > 0) {
        const narrow = window.matchMedia('(max-width: 575px)');
        let chart;
        const draw = () => {
            chart?.destroy();
            const config = radarConfiguration(radarProfile, radarBenchmark, scale, { compact: narrow.matches });
            radar.dataset.chartType = config.type;
            if (config.options.indexAxis === 'y') radar.parentElement.style.height = Math.max(320, radarProfile.aspects.length * 44 + 90) + 'px';
            else radar.parentElement.style.removeProperty('height');
            config.options.plugins.tooltip = { callbacks: { label: ctx => `${ctx.dataset.label}: ${ctx.raw === null ? '-' : fmt.format(ctx.raw)} (skala ${scale.min}-${scale.max})` } };
            chart = new Chart(radar, config);
        };
        narrow.addEventListener('change', draw);
        draw();
    }

    const body = document.getElementById('question-distribution-rows');
    for (const row of questionDistributions(employees, aspects, '', scale)) {
        const tr = document.createElement('tr'), title = document.createElement('th');
        title.scope = 'row'; title.textContent = row.name; tr.append(title);
        for (const value of [...row.counts, row.total, row.average === null ? '-' : fmt.format(row.average), row.total ? fmt.format(row.lowCount / row.total * 100) + '%' : '-']) {
            const td = document.createElement('td'); td.className = 'text-center text-nowrap'; td.textContent = value; tr.append(td);
        }
        body.append(tr);
    }

    const threshold = document.getElementById('low-score-threshold');
    const list = document.getElementById('employee-ranking');
    if (threshold && list) {
        const more = document.getElementById('employee-ranking-more');
        let showAll = false;
        const open = id => { const url = new URL(source.dataset.summaryUrl); url.searchParams.set('employee', id); url.searchParams.set('threshold', threshold.value); window.location.assign(url); };
        const row = (e, cutoff) => {
            const li = document.createElement('li'), name = document.createElement('button'), track = document.createElement('span'), bar = document.createElement('span'), value = document.createElement('span'), low = document.createElement('span');
            li.className = 'employee-ranking-row'; li.dataset.employeeId = e.id;
            name.type = 'button'; name.className = 'employee-ranking-name'; name.textContent = e.name; name.addEventListener('click', () => open(e.id));
            track.className = 'employee-ranking-track';
            track.setAttribute('aria-hidden', 'true');
            bar.className = 'employee-ranking-bar'; bar.style.width = scalePosition(e.average, scale) + '%';
            track.append(bar);
            if (periodAverage !== null) { const mark = document.createElement('span'); mark.className = 'employee-ranking-mark'; mark.style.left = scalePosition(periodAverage, scale) + '%'; track.append(mark); }
            value.className = 'employee-ranking-value'; value.textContent = fmt.format(e.average);
            low.className = 'employee-ranking-low' + (e.lowCount ? ' has-low' : '');
            low.innerHTML = e.lowCount ? '<i class="bi bi-exclamation-circle" aria-hidden="true"></i> ' : '';
            low.append(`${e.lowCount}/${e.evaluatorCount} laporan rendah`);
            li.title = `${e.name}: rata-rata ${fmt.format(e.average)} dari ${e.evaluatorCount} laporan; ${e.lowCount} di bawah ${fmt.format(cutoff)}`;
            li.append(name, track, value, low);
            return li;
        };
        const update = () => {
            if (!threshold.checkValidity()) return;
            const cutoff = Number(threshold.value);
            const ranked = rankEmployees(employeeMetrics(employees, cutoff));
            document.getElementById('current-threshold').textContent = fmt.format(cutoff);
            document.getElementById('low-report-total').textContent = ranked.reduce((sum, e) => sum + e.lowCount, 0);
            document.getElementById('low-employee-total').textContent = ranked.filter(e => e.lowCount > 0).length;
            const visible = showAll ? ranked : ranked.slice(0, RANKING_LIMIT);
            list.replaceChildren(...visible.map(e => row(e, cutoff)));
            document.getElementById('chart-empty').hidden = ranked.length > 0;
            more.hidden = ranked.length <= RANKING_LIMIT;
            more.textContent = showAll ? `Tampilkan ${RANKING_LIMIT} terendah saja` : `Tampilkan semua (${ranked.length} pegawai)`;
        };
        more.addEventListener('click', () => { showAll = !showAll; update(); });
        threshold.addEventListener('input', update);
        update();
    }
}
