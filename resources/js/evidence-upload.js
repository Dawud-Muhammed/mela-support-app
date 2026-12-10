document.querySelectorAll('[data-evidence-input]').forEach((input) => {
    const preview = input.closest('[data-upload-wrapper]')?.querySelector('[data-upload-preview]');
    const maxKib = Number(input.dataset.maxUploadKib || 20480);

    input.addEventListener('change', () => {
        const files = Array.from(input.files ?? []);
        preview?.replaceChildren();
        input.setCustomValidity('');

        if (files.length > 3) {
            input.setCustomValidity('Please select up to 3 files.');
        } else {
            const oversizedFile = files.find((file) => file.size > maxKib * 1024);
            if (oversizedFile) {
                input.setCustomValidity(`"${oversizedFile.name}" exceeds the ${Math.round(maxKib / 1024)} MB upload limit.`);
            }
        }

        if (!input.reportValidity() || !preview) {
            return;
        }

        files.forEach((file) => {
            const item = document.createElement('div');
            item.className = 'min-w-0 break-words rounded-lg bg-[var(--surface-subtle)] px-3 py-2 text-sm text-muted';
            const sizeMb = (file.size / 1048576).toFixed(2);
            item.textContent = `${file.name} (${sizeMb} MB)`;
            preview.appendChild(item);
        });
    });
});
