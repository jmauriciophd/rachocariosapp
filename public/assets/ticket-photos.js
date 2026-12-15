(() => {
    const widget = document.querySelector('[data-ticket-photos]');
    if (!widget || typeof DataTransfer !== 'function' || typeof URL.createObjectURL !== 'function') return;

    const form = widget.closest('form');
    const titleRow = widget.querySelector('.ticket-photo-title-row');
    const summary = widget.querySelector('[data-photo-summary]');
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
    let dragDepth = 0;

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

    widget.dataset.photosEnhanced = "true";

    function syncInput() {
        const transfer = new DataTransfer();
        for (const item of selected) transfer.items.add(item.file);
        gallery.files = transfer.files;
    }

    function render() {
        previews.replaceChildren(...selected.map(({file, url}, index) => {
            const item = document.createElement('li');
            item.className = 'ticket-photo-preview';
            const image = document.createElement('img');
            image.src = url;
            image.alt = file.name ? 'Prévia de ' + file.name : 'Prévia da foto ' + (index + 1);
            image.loading = 'lazy';
            image.decoding = 'async';

            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'ticket-photo-remove';
            remove.textContent = '×';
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
            item.append(image, remove);
            return item;
        }));
        previews.hidden = selected.length === 0;
        summary.hidden = gallery.disabled || (selected.length === 0 && error.hidden);
        form.toggleAttribute('data-ticket-photo-pending', selected.length > 0);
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
        if (gallery.disabled) return;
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

    function setMenu(open) {
        options.hidden = !open;
        toggle.setAttribute('aria-expanded', String(open));
    }

    function clearSelection() {
        endDrag();
        setMenu(false);
        for (const item of selected.splice(0)) URL.revokeObjectURL(item.url);
        syncInput();
        clearError();
        render();
    }

    widget.addEventListener('rancho:photos-restore', event => {
        if (gallery.disabled) return;
        clearSelection();
        addFiles(event.detail);
    });
    widget.addEventListener('rancho:photo-permission', () => {
        if (gallery.disabled) clearSelection();
    });
    toggle.addEventListener('click', () => setMenu(options.hidden));
    widget.addEventListener('keydown', event => {
        if (event.key !== 'Escape' || options.hidden) return;
        setMenu(false);
        toggle.focus();
    });
    document.addEventListener('pointerdown', event => {
        if (!options.hidden && !toggle.contains(event.target) && !options.contains(event.target)) setMenu(false);
    });
    for (const source of ['camera', 'gallery']) {
        const input = source === 'camera' ? camera : gallery;
        widget.querySelector('[data-photo-source="' + source + '"]').addEventListener('click', () => {
            setMenu(false);
            toggle.focus();
            input.click();
        });
    }

    const hasDraggedFiles = event => Array.from(event.dataTransfer?.types || []).includes('Files');
    function endDrag() {
        dragDepth = 0;
        titleRow.removeAttribute('data-photo-dragging');
    }

    form.addEventListener('dragenter', event => {
        if (gallery.disabled || !hasDraggedFiles(event)) return;
        event.preventDefault();
        dragDepth++;
        titleRow.setAttribute('data-photo-dragging', '');
    });
    form.addEventListener('dragover', event => {
        if (gallery.disabled || !hasDraggedFiles(event)) return;
        event.preventDefault();
        event.dataTransfer.dropEffect = 'copy';
        titleRow.setAttribute('data-photo-dragging', '');
    });
    form.addEventListener('dragleave', event => {
        if (gallery.disabled || !hasDraggedFiles(event)) return;
        if (--dragDepth <= 0) endDrag();
    });
    form.addEventListener('drop', event => {
        if (gallery.disabled || (!event.dataTransfer?.files.length && !hasDraggedFiles(event))) return;
        event.preventDefault();
        endDrag();
        setMenu(false);
        addFiles([...event.dataTransfer.files]);
    });
    gallery.addEventListener('change', () => addFiles([...gallery.files]));
    camera.addEventListener('change', () => {
        addFiles([...camera.files]);
        camera.value = '';
    });
    form.addEventListener('reset', clearSelection);
    window.addEventListener('pagehide', event => {
        if (!event.persisted) for (const item of selected) URL.revokeObjectURL(item.url);
    });

    widget.querySelector('[data-photo-native]').hidden = true;
    widget.querySelector('[data-photo-tools]').hidden = gallery.disabled;
    if (!gallery.disabled && gallery.files.length) addFiles([...gallery.files]);
})();
