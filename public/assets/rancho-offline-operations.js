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
        connectivity(state) {
            const node = element('offline-connectivity');
            const notice = element('offline-connection-message');
            const states = {
                online: ['Conectado', 'success', ''],
                reconnecting: ['Reconectando…', 'primary', 'Reconectando ao servidor do Rancho…'],
                offline: ['Modo offline', 'warning', 'Ainda offline. Tentando se reconectar automaticamente.'],
            };
            const [label, variant, text] = states[state];
            if (node.dataset.state === state) return;
            node.dataset.state = state;
            node.textContent = label;
            node.className = 'badge text-bg-' + variant;
            notice.dataset.state = state;
            notice.textContent = text;
            notice.hidden = !text;
        },
        sync(label, variant) {
            const node = element('offline-sync');
            node.textContent = label;
            node.className = 'badge text-bg-' + variant;
        },
    };
})();
