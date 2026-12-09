window.RanchoOfflineOperations = (() => {
    const element = id => document.getElementById(id);
    const noteForm = element('offline-note');
    let onNote;

    function openNote(id, note = '') {
        noteForm.reset();
        noteForm.dataset.protocol = String(id);
        noteForm.elements.note.value = note;
        element('offline-note-heading').textContent = 'Andamento do chamado #' + id;
        noteForm.hidden = false;
        noteForm.elements.note.focus();
    }

    function closeNote() {
        noteForm.reset();
        delete noteForm.dataset.protocol;
        noteForm.hidden = true;
    }

    element('offline-note-close').addEventListener('click', closeNote);
    noteForm.addEventListener('submit', event => {
        event.preventDefault();
        onNote?.(event, Number(noteForm.dataset.protocol), new FormData(noteForm));
    });

    return {
        clear: closeNote,
        openNote,
        closeNote,
        note(handler) { onNote = handler; },
        connectivity(online) {
            const node = element('offline-connectivity');
            node.textContent = online ? 'Conectado' : 'Modo offline';
            node.className = 'badge text-bg-' + (online ? 'success' : 'warning');
        },
        sync(label, variant) {
            const node = element('offline-sync');
            node.textContent = label;
            node.className = 'badge text-bg-' + variant;
        },
    };
})();
