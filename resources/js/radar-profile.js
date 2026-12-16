// compact: layar sempit memakai batang horizontal karena label radar tidak terbaca.
export function radarConfiguration(profile, benchmark, scale, { compact = false } = {}) {
    const isRadar = profile.aspects.length >= 3 && !compact;
    const horizontal = !isRadar && compact;
    return {
        type: isRadar ? 'radar' : 'bar',
        data: {
            labels: profile.aspects.map(aspect => aspect.name),
            datasets: [
                { label: profile.label, data: profile.aspects.map(aspect => aspect.average_score), borderColor: '#2854d5', backgroundColor: 'rgba(40,84,213,0.18)', pointBackgroundColor: '#fff', pointBorderColor: '#2854d5', pointBorderWidth: 2, pointRadius: 4, borderWidth: 2 },
                { label: 'Rata-rata periode', data: profile.aspects.map(aspect => benchmark.aspects.find(item => item.id === aspect.id)?.average_score ?? null), borderColor: '#596579', backgroundColor: 'rgba(89,101,121,0.05)', borderDash: [6, 5], pointRadius: 2, borderWidth: 2, fill: false },
            ],
        },
        options: {
            responsive: true, maintainAspectRatio: false, animation: false,
            scales: isRadar ? { r: { min: scale.min, max: scale.max, ticks: { maxTicksLimit: 6, color: '#596579', backdropColor: 'transparent' }, grid: { color: '#dce2ec' }, angleLines: { color: '#dce2ec' }, pointLabels: { color: '#344059', display: profile.aspects.length <= 12, callback: label => label.length > 32 ? label.slice(0, 29) + '...' : label } } } : horizontal ? { x: { min: scale.min, max: scale.max }, y: { ticks: { autoSkip: false, callback(value) { const label = this.getLabelForValue(value); return label.length > 22 ? label.slice(0, 19) + '...' : label; } } } } : { y: { min: scale.min, max: scale.max } },
            ...(horizontal ? { indexAxis: 'y' } : {}),
            plugins: { legend: { position: 'bottom', labels: { color: '#596579', padding: 20, boxWidth: 20, boxHeight: 2 } } },
        },
    };
}
