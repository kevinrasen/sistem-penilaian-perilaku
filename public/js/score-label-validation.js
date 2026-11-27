export function validateScoreLabels(inputs) {
    const fields = [...inputs];
    for (const field of fields) {
        const duplicate = field.value !== '' && fields.some(other => other !== field && other.value !== '' && Number(other.value) === Number(field.value));
        field.setCustomValidity(duplicate ? 'Nilai sudah memiliki label.' : '');
    }
}
