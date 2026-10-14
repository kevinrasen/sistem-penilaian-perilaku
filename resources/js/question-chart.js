import Chart from 'chart.js/auto';
import { questionDistributions, scoreBand, SCORE_BANDS } from './dashboard-metrics';

const source = document.getElementById('question-chart-data');
if (source) {
    const { employees, aspects } = JSON.parse(source.textContent);
    const filter = document.getElementById('question-employee');
    const canvas = document.getElementById('question-bubble-chart');
    const formatter = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 });
    let chart;

    function update() {
        const rows = questionDistributions(employees, aspects, filter.value);
        const hasData = rows.some(row => row.total > 0);
        document.getElementById('question-empty').hidden = hasData;
        document.getElementById('question-chart-scroll').hidden = !hasData;
        document.getElementById('question-report-count').textContent = rows[0]?.total ?? 0;
        const tbody = document.getElementById('question-distribution-rows');
        tbody.replaceChildren();
        for (const row of rows) {
            const tr = document.createElement('tr');
            const title = document.createElement('th');
            title.scope = 'row';
            title.textContent = row.name;
            tr.append(title);
            for (const value of [...row.counts, row.total, row.average === null ? '-' : formatter.format(row.average), row.total ? `${formatter.format(row.lowCount / row.total * 100)}%` : '-']) {
                const td = document.createElement('td');
                td.className = 'text-center text-nowrap';
                td.textContent = value;
                tr.append(td);
            }
            tbody.append(tr);
        }
        if (!hasData) {
            chart?.destroy();
            chart = null;
            return;
        }
        const maxCount = Math.max(1, ...rows.flatMap(row => row.counts));
        const points = rows.flatMap((row, index) => row.counts.flatMap((count, scoreIndex) => count ? [{
            x: scoreIndex + 1, y: index, r: 19 * Math.sqrt(count / maxCount), count, row,
        }] : []));
        const datasets = SCORE_BANDS.map((band, index) => ({
            label: `Skor ${band.label}`,
            backgroundColor: band.fill,
            borderColor: band.border,
            borderWidth: 1.5,
            data: points.filter(point => scoreBand(point.x) === index),
        }));
        if (chart) {
            chart.data.datasets = datasets;
            chart.update();
            return;
        }
        chart = new Chart(canvas, {
            type: 'bubble',
            data: { datasets },
            options: {
                responsive: true, maintainAspectRatio: false, animation: false,
                layout: { padding: { top: 18, bottom: 18, right: 22 } },
                plugins: {
                    legend: { display: false },
                    tooltip: { callbacks: {
                        title: items => items[0].raw.row.name,
                        label: context => {
                            const { x, count, row } = context.raw;
                            return [`Skor ${x}: ${count} jawaban (${formatter.format(count / row.total * 100)}%)`, `Rata-rata aspek: ${formatter.format(row.average)}/10`, `Total: ${row.total} jawaban`];
                        },
                    } },
                },
                scales: {
                    x: { min: 0.5, max: 10.5, title: { display: true, text: 'Skor jawaban / 10' }, afterBuildTicks: axis => { axis.ticks = Array.from({ length: 10 }, (_, index) => ({ value: index + 1 })); }, grid: { color: '#e7ebee' } },
                    y: { min: -0.5, max: rows.length - 0.5, reverse: true, afterBuildTicks: axis => { axis.ticks = rows.map((_, index) => ({ value: index })); }, ticks: { autoSkip: false, callback: value => rows[value]?.name ?? '', font: { size: 11 } }, grid: { color: '#e7ebee' } },
                },
            },
        });
    }
    filter.addEventListener('change', update);
    update();
}
