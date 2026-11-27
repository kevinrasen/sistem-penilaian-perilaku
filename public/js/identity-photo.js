document.querySelectorAll('[data-photo-editor]').forEach(editor => {
    const input = editor.querySelector('[data-photo-input]');
    const image = editor.querySelector('[data-photo-preview]');
    const placeholder = editor.querySelector('[data-photo-placeholder]');
    const remove = editor.querySelector('[data-photo-remove]');
    const status = editor.querySelector('[data-photo-status]');
    const original = image.getAttribute('src');
    let preview;
    const sync = () => {
        if (preview) URL.revokeObjectURL(preview);
        const file = input.files[0];
        const invalid = file && (file.size > 2 * 1024 * 1024 || !['image/jpeg', 'image/png', 'image/webp'].includes(file.type));
        input.setCustomValidity(invalid ? 'Pilih JPG, PNG, atau WebP berukuran maksimal 2 MB.' : '');
        preview = file && !invalid ? URL.createObjectURL(file) : null;
        const source = preview || (remove?.checked ? null : original);
        image.hidden = !source;
        placeholder.hidden = !!source;
        if (source) image.src = source;
        status.textContent = invalid ? input.validationMessage : file ? 'Foto baru akan digunakan setelah disimpan.' : remove?.checked ? 'Foto akan dihapus setelah disimpan.' : '';
    };
    input.addEventListener('change', sync);
    remove?.addEventListener('change', sync);
    sync();
});
