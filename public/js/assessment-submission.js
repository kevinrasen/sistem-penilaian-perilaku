export function bindAssessmentSubmission(form, status, host = window) {
    const button = form.querySelector('button[type="submit"]');
    let submitting = false;
    form.addEventListener('submit', event => {
        if (event.defaultPrevented) return;
        if (submitting || !form.checkValidity()) {
            event.preventDefault();
            return;
        }
        submitting = true;
        button.disabled = true;
        form.setAttribute('aria-busy', 'true');
        status.textContent = 'Mengirim penilaian...';
    });
    host.addEventListener('pageshow', () => {
        submitting = false;
        button.disabled = false;
        form.setAttribute('aria-busy', 'false');
        status.textContent = '';
    });
}
