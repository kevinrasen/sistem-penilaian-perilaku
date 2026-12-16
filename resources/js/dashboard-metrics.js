export const DEFAULT_THRESHOLD = 6;

export const SCORE_BANDS = [
    { label: '1-5', border: '#b92e3c', fill: 'rgba(196, 59, 70, 0.68)' },
    { label: '6-7', border: '#996a00', fill: 'rgba(228, 173, 30, 0.72)' },
    { label: '8-10', border: '#146c43', fill: 'rgba(25, 135, 84, 0.65)' },
];

export function scoreBand(score, low = 6, high = 8) {
    return score < low ? 0 : score < high ? 1 : 2;
}

export function questionDistributions(employees, aspects, employeeId = '', scale = { min: 1, max: 10, low: 6 }) {
    const selected = employeeId === '' ? employees : employees.filter(employee => String(employee.id) === String(employeeId));
    return aspects.map(aspect => {
        const scores = selected.flatMap(employee => employee.aspects?.find(item => item.id === aspect.id)?.scores ?? [])
            .filter(score => Number.isInteger(score) && score >= scale.min && score <= scale.max);
        return {
            ...aspect,
            counts: Array.from({ length: scale.max - scale.min + 1 }, (_, index) => scores.filter(score => score === index + scale.min).length),
            total: scores.length,
            average: scores.length ? scores.reduce((sum, score) => sum + score, 0) / scores.length : null,
            lowCount: scores.filter(score => score < scale.low).length,
        };
    });
}

export function employeeMetrics(employees, threshold = DEFAULT_THRESHOLD) {
    return employees.filter(employee => employee.scores.length > 0).map(employee => {
        const lowCount = employee.scores.filter(score => score < threshold).length;
        return {
            ...employee,
            evaluatorCount: employee.scores.length,
            lowCount,
            lowPercentage: lowCount / employee.scores.length * 100,
        };
    });
}

// Urutan daftar pegawai: rata-rata terendah dulu agar yang perlu dibahas berada di atas.
export function rankEmployees(metrics) {
    return [...metrics].sort((a, b) => a.average - b.average || b.lowCount - a.lowCount || a.name.localeCompare(b.name));
}

// Lebar batang sebagai persen dari rentang skala instrumen (bukan dari nol).
export function scalePosition(value, scale) {
    return Math.min(100, Math.max(0, (value - scale.min) / (scale.max - scale.min) * 100));
}
