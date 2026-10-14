import Chart from 'chart.js/auto';
import { employeeMetrics, bubbleRadius, questionDistributions, scoreBand, SCORE_BANDS } from './dashboard-metrics';
const source = document.getElementById('visualization-data');
if (source) {
    const { employees, aspects, selectedEmployee, scale } = JSON.parse(source.textContent);
    const fmt = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 });
    const radar = document.getElementById('employee-radar-chart');
    const individual = employees.find(e => e.id === selectedEmployee);
    if (radar && individual?.scores.length) {
        const isRadar = individual.aspects.length >= 3;
        radar.dataset.chartType = isRadar ? 'radar' : 'bar';
        new Chart(radar, {
            type: isRadar ? 'radar' : 'bar',
            data: { labels: individual.aspects.map(a => a.name), datasets: [{ label: individual.name, data: individual.aspects.map(a => a.average_score), borderColor: '#198754', backgroundColor: 'rgba(25,135,84,0.18)', pointBackgroundColor: '#198754', borderWidth: 2 }] },
            options: {
                responsive: true, maintainAspectRatio: false, animation: false,
                scales: isRadar ? { r: { min: scale.min, max: scale.max, ticks: { maxTicksLimit: 6 }, pointLabels: { display: individual.aspects.length <= 12, callback: label => label.length > 32 ? label.slice(0, 29) + '...' : label } } } : { y: { min: scale.min, max: scale.max } },
                plugins: { legend: { display: false }, tooltip: { callbacks: { label: ctx => `Rata-rata: ${fmt.format(ctx.raw)} / ${scale.max} (${individual.scores.length} jawaban valid)` } } },
            },
        });
    }
    const rows = questionDistributions(employees, aspects, '', scale);
    const hasData = rows.some(row => row.total);
    document.getElementById('question-report-count').textContent = rows[0]?.total ?? 0;
    document.getElementById('question-empty').hidden = hasData;
    document.getElementById('question-chart-scroll').hidden = !hasData;
    const body = document.getElementById('question-distribution-rows');
    for (const row of rows) {
        const tr = document.createElement('tr'), title = document.createElement('th');
        title.scope = 'row'; title.textContent = row.name; tr.append(title);
        for (const value of [...row.counts, row.total, row.average === null ? '-' : fmt.format(row.average), row.total ? fmt.format(row.lowCount / row.total * 100) + '%' : '-']) {
            const td = document.createElement('td'); td.className = 'text-center text-nowrap'; td.textContent = value; tr.append(td);
        }
        body.append(tr);
    }
    if (hasData) {
        const maxCount = Math.max(1, ...rows.flatMap(row => row.counts));
        const points = rows.flatMap((row, y) => row.counts.flatMap((count, i) => count ? [{ x: i + scale.min, y, r: 19 * Math.sqrt(count / maxCount), row, count }] : []));
        const canvas = document.getElementById('question-bubble-chart');
        canvas.parentElement.style.height = Math.max(360, rows.length * 46 + 100) + 'px';
        new Chart(canvas, {
            type: 'bubble',
            data: { datasets: SCORE_BANDS.map((band, i) => ({ label: ['Rendah', 'Menengah', 'Tinggi'][i], backgroundColor: band.fill, borderColor: band.border, borderWidth: 1.5, data: points.filter(p => scoreBand(p.x, scale.low, scale.high) === i) })) },
            options: {
                responsive: true, maintainAspectRatio: false, animation: false, layout: { padding: 20 },
                plugins: { legend: { display: false }, tooltip: { callbacks: { title: items => items[0].raw.row.name, label: ctx => `Skor ${ctx.raw.x}: ${ctx.raw.count} jawaban (${fmt.format(ctx.raw.count / ctx.raw.row.total * 100)}%)` } } },
                scales: {
                    x: { min: scale.min - 0.5, max: scale.max + 0.5, title: { display: true, text: 'Skor jawaban' }, ticks: { precision: 0, maxTicksLimit: 12 } },
                    y: { min: -0.5, max: rows.length - 0.5, reverse: true, afterBuildTicks: axis => axis.ticks = rows.map((_, i) => ({ value: i })), ticks: { autoSkip: false, callback: v => { const label = rows[v]?.name ?? ''; return label.length > 24 ? label.slice(0, 21) + '...' : label; }, font: { size: 11 } } },
                },
            },
        });
    }
    let chart;
    const threshold = document.getElementById('low-score-threshold');
    const canvas = document.getElementById('employee-bubble-chart');
    const open = id => { const url = new URL(source.dataset.summaryUrl); url.searchParams.set('employee', id); url.searchParams.set('threshold', threshold.value); window.location.assign(url); };
    const update = () => {
        if (!threshold.checkValidity()) return;
        const value = Number(threshold.value);
        const metrics = employeeMetrics(employees, value);
        document.getElementById('current-threshold').textContent = fmt.format(value);
        document.getElementById('low-report-total').textContent = metrics.reduce((sum, e) => sum + e.lowCount, 0);
        document.getElementById('low-employee-total').textContent = metrics.filter(e => e.lowCount > 0).length;
        const ranking = document.getElementById('low-score-ranking'); ranking.replaceChildren();
        const ranked = metrics.filter(e => e.lowCount > 0).sort((a, b) => b.lowCount - a.lowCount || b.lowPercentage - a.lowPercentage || a.name.localeCompare(b.name));
        for (const e of ranked.slice(0, 5)) {
            const li = document.createElement('li'), button = document.createElement('button'), detail = document.createElement('span');
            li.className = 'd-flex justify-content-between gap-3 py-3 border-bottom';
            button.className = 'btn btn-link p-0 text-start text-body text-decoration-none fw-semibold'; button.type = 'button'; button.textContent = e.name; button.addEventListener('click', () => open(e.id));
            detail.className = 'small text-nowrap'; detail.textContent = `${e.lowCount}/${e.evaluatorCount} (${fmt.format(e.lowPercentage)}%)`; li.append(button, detail); ranking.append(li);
        }
        document.getElementById('ranking-empty').hidden = ranked.length > 0;
        document.getElementById('chart-empty').hidden = metrics.length > 0;
        canvas.parentElement.hidden = !metrics.length;
        if (!metrics.length) { chart?.destroy(); chart = null; return; }
        const maxLow = Math.max(1, ...metrics.map(e => e.lowCount));
        const maxX = Math.max(...metrics.map(e => e.evaluatorCount)) + 1;
        const points = metrics.map(e => ({ x: e.evaluatorCount, y: e.average, r: bubbleRadius(e.lowCount, maxLow), employee: e })).sort((a, b) => b.r - a.r);
        const datasets = [
            { label: 'Ada laporan rendah', data: points.filter(p => p.employee.lowCount > 0), backgroundColor: 'rgba(196,59,70,0.5)', borderColor: '#b92e3c' },
            { label: 'Tanpa laporan rendah', data: points.filter(p => !p.employee.lowCount), backgroundColor: '#ffffff', borderColor: '#69747c', borderWidth: 2 },
        ];
        if (chart) { chart.data.datasets = datasets; chart.update(); return; }
        chart = new Chart(canvas, {
            type: 'bubble', data: { datasets },
            options: {
                responsive: true, maintainAspectRatio: false, animation: false, layout: { padding: 24 },
                onClick: (_, points) => { const p = points[0]; if (p) open(chart.data.datasets[p.datasetIndex].data[p.index].employee.id); },
                plugins: { legend: { position: 'bottom', labels: { usePointStyle: true } }, tooltip: { callbacks: { title: items => items[0].raw.employee.name, label: ctx => [`Rata-rata: ${fmt.format(ctx.raw.y)} / ${scale.max}`, `Penilai: ${ctx.raw.x}`, `Laporan rendah: ${ctx.raw.employee.lowCount}`] } } },
                scales: { x: { min: 0, max: maxX, ticks: { precision: 0 }, title: { display: true, text: 'Jumlah penilai' } }, y: { min: scale.min - (scale.max - scale.min) * 0.05, max: scale.max + (scale.max - scale.min) * 0.05, title: { display: true, text: 'Rata-rata pada skala instrumen' } } },
            },
        });
    };
    threshold.addEventListener('input', update); update();
}
