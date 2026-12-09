(() => {
    const widget = document.querySelector('[data-ticket-photos]');
    if (!widget || typeof DataTransfer !== 'function' || typeof URL.createObjectURL !== 'function') return;

    const gallery = widget.querySelector('input[name="photos[]"]');
    const camera = widget.querySelector('[data-photo-camera]');
    const toggle = widget.querySelector('[data-photo-toggle]');
    const options = widget.querySelector('[data-photo-options]');
    const previews = widget.querySelector('[data-photo-previews]');
    const status = widget.querySelector('[data-photo-status]');
    const error = widget.querySelector('[data-photo-error]');
    const maxCount = 5;
    const maxBytes = 5 * 1024 * 1024;
    const validTypes = new Set(['image/jpeg', 'image/png', 'image/webp']);
    const selected = [];

    // Browsers without writable FileList keep the normal multipart input.
    try {
        const sampleInput = document.createElement('input');
        sampleInput.type = 'file';
        const sampleFiles = new DataTransfer();
        sampleFiles.items.add(new File(['x'], 'teste.jpg', {type: 'image/jpeg'}));
        sampleInput.files = sampleFiles.files;
        if (sampleInput.files.length !== 1) return;
    } catch {
        return;
    }

    function syncInput() {
        const transfer = new DataTransfer();
        for (const item of selected) transfer.items.add(item.file);
        gallery.files = transfer.files;
    }

    function render() {
        previews.replaceChildren(...selected.map(({file, url}, index) => {
            const item = document.createElement('li');
            item.className = 'col-6 col-sm-4 col-lg-3';
            const card = document.createElement('div');
            card.className = 'border rounded p-2 h-100';
            const surface = document.createElement('div');
            surface.className = 'ratio ratio-4x3';
            const image = document.createElement('img');
            image.className = 'rounded object-fit-cover';
            image.src = url;
            image.alt = file.name ? 'Prévia de ' + file.name : 'Prévia da foto ' + (index + 1);
            image.loading = 'lazy';
            image.decoding = 'async';
            surface.append(image);

            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'btn btn-outline-secondary btn-sm mt-2 w-100';
            remove.textContent = 'Remover';
            remove.setAttribute('aria-label', 'Remover foto ' + (index + 1) + (file.name ? ': ' + file.name : ''));
            remove.addEventListener('click', () => {
                const [removed] = selected.splice(index, 1);
                URL.revokeObjectURL(removed.url);
                syncInput();
                clearError();
                render();
                const buttons = previews.querySelectorAll('button');
                (buttons[Math.min(index, buttons.length - 1)] || toggle).focus();
            });
            card.append(surface, remove);
            item.append(card);
            return item;
        }));
        previews.hidden = selected.length === 0;
        status.textContent = selected.length + ' de ' + maxCount + ' fotos selecionadas.';
    }

    function clearError() {
        error.hidden = true;
        error.textContent = '';
    }

    function identity(file) {
        return JSON.stringify([file.name, file.size, file.lastModified, file.type]);
    }

    function addFiles(files) {
        const messages = new Set();
        const known = new Set(selected.map(item => identity(item.file)));
        for (const file of files) {
            const key = identity(file);
            if (known.has(key)) continue;
            if (!(validTypes.has(file.type) || (!file.type && /\.(?:jpe?g|png|webp)$/i.test(file.name)))) {
                messages.add('Escolha fotos em JPG, PNG ou WebP.');
                continue;
            }
            if (!file.size || file.size > maxBytes) {
                messages.add('Cada foto deve ter até 5 MB e não pode estar vazia.');
                continue;
            }
            if (selected.length >= maxCount) {
                messages.add('Limite de 5 fotos atingido. Remova uma para anexar outra.');
                continue;
            }
            selected.push({file, url: URL.createObjectURL(file)});
            known.add(key);
        }
        syncInput();
        if (messages.size) {
            error.hidden = false;
            error.textContent = [...messages].join(' ');
        } else {
            clearError();
        }
        render();
    }

    toggle.addEventListener('click', () => {
        options.hidden = !options.hidden;
        toggle.setAttribute('aria-expanded', String(!options.hidden));
    });
    options.addEventListener('keydown', event => {
        if (event.key !== 'Escape') return;
        options.hidden = true;
        toggle.setAttribute('aria-expanded', 'false');
        toggle.focus();
    });
    widget.querySelector('[data-photo-source="camera"]').addEventListener('click', () => camera.click());
    widget.querySelector('[data-photo-source="gallery"]').addEventListener('click', () => gallery.click());
    gallery.addEventListener('change', () => addFiles([...gallery.files]));
    camera.addEventListener('change', () => {
        addFiles([...camera.files]);
        camera.value = '';
    });
    widget.closest('form').addEventListener('reset', () => {
        for (const item of selected.splice(0)) URL.revokeObjectURL(item.url);
        clearError();
        render();
    });
    window.addEventListener('pagehide', event => {
        if (!event.persisted) for (const item of selected) URL.revokeObjectURL(item.url);
    });

    widget.querySelector('[data-photo-native]').hidden = true;
    widget.querySelector('[data-photo-tools]').hidden = false;
    if (gallery.files.length) addFiles([...gallery.files]);
})();
