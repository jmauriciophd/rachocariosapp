window.RanchoOfflineOperations = (() => {
    const element = id => document.getElementById(id);
    const tickets = element('offline-tickets');
    const knowledge = element('offline-knowledge');
    const noteForm = element('offline-note');
    let localData = {};
    let onNote;

    function text(tag, content) {
        const node = document.createElement(tag);
        node.textContent = content;
        return node;
    }

    const normalized = value => value.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');

    function renderTickets() {
        const term = normalized(element('offline-find-ticket').value.trim());
        const protocol = term.match(/^(?:(?:chamado|protocolo)\s+)?#?\s*(\d+)$/);
        const items = (localData.tickets || []).filter(ticket => protocol
            ? String(ticket.id) === protocol[1]
            : normalized(ticket.id + ' ' + ticket.title + ' ' + ticket.status).includes(term));
        tickets.replaceChildren(...items.map(ticket => {
            const details = document.createElement('details');
            details.className = 'border rounded p-2';
            details.append(text('summary', '#' + ticket.id + ' · ' + ticket.title),
                text('p', ticket.status + ' · ' + ticket.priority + ' · ' + (ticket.assignee || 'Sem responsável') + ' · ' + ticket.updated));
            const history = document.createElement('ul');
            for (const event of ticket.history) {
                history.append(text('li', event.date + ' · ' + event.action + (event.note ? ' · ' + event.note : '')));
            }
            details.append(history);
            if (ticket.can_note) {
                const button = text('button', 'Registrar andamento');
                button.type = 'button';
                button.className = 'btn btn-sm btn-outline-primary';
                button.addEventListener('click', () => openNote(ticket.id));
                details.append(button);
            }
            return details;
        }));
        if (!items.length) tickets.append(text('p', 'Nenhum chamado no recorte sincronizado.'));
    }

    function renderKnowledge() {
        const term = normalized(element('offline-find-knowledge').value.trim());
        const items = (localData.knowledge || []).filter(article =>
            normalized(article.title + ' ' + article.body).includes(term));
        knowledge.replaceChildren(...items.map(article => {
            const details = document.createElement('details');
            details.className = 'border rounded p-2';
            details.append(text('summary', article.title), text('pre', article.body));
            details.lastChild.className = 'text-wrap mt-2';
            return details;
        }));
        if (!items.length) knowledge.append(text('p', 'Nenhum procedimento no recorte sincronizado.'));
    }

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

    element('offline-find-ticket').addEventListener('input', renderTickets);
    element('offline-find-knowledge').addEventListener('input', renderKnowledge);
    element('offline-note-close').addEventListener('click', closeNote);
    noteForm.addEventListener('submit', event => {
        event.preventDefault();
        onNote?.(event, Number(noteForm.dataset.protocol), new FormData(noteForm));
    });

    return {
        render(data) {
            localData = data || {};
            renderTickets();
            renderKnowledge();
        },
        clear() {
            localData = {};
            tickets.replaceChildren();
            knowledge.replaceChildren();
            closeNote();
        },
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
