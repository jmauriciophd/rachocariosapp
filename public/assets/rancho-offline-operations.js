window.RanchoOfflineOperations = (() => {
    const element = id => document.getElementById(id);
    const tickets = element('offline-tickets');
    const knowledge = element('offline-knowledge');
    const noteForm = element('offline-note');
    let ticketIndex = [];
    let knowledgeIndex = [];
    let renderedTickets = null;
    let renderedKnowledge = null;
    let onNote;

    function text(tag, content) {
        const node = document.createElement(tag);
        node.textContent = content;
        return node;
    }

    const normalized = value => value.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');

    const sameSelection = (before, after) => before !== null && before.length === after.length
        && before.every((item, index) => item === after[index]);

    function renderTickets() {
        const term = normalized(element('offline-find-ticket').value.trim());
        const protocol = term.match(/^(?:(?:chamado|protocolo)\s+)?#?\s*(\d+)$/);
        const items = ticketIndex.filter(({ticket, keyword}) => protocol
            ? String(ticket.id) === protocol[1]
            : keyword.includes(term));
        if (sameSelection(renderedTickets, items)) return;
        renderedTickets = items;
        tickets.replaceChildren(...items.map(item => {
            if (item.node) return item.node;
            const ticket = item.ticket;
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
            item.node = details;
            return details;
        }));
        if (!items.length) tickets.append(text('p', 'Nenhum chamado no recorte sincronizado.'));
    }

    function renderKnowledge() {
        const term = normalized(element('offline-find-knowledge').value.trim());
        const items = knowledgeIndex.filter(({keyword}) => keyword.includes(term));
        if (sameSelection(renderedKnowledge, items)) return;
        renderedKnowledge = items;
        knowledge.replaceChildren(...items.map(item => {
            if (item.node) return item.node;
            const details = document.createElement('details');
            details.className = 'border rounded p-2';
            details.append(text('summary', item.article.title), text('pre', item.article.body));
            details.lastChild.className = 'text-wrap mt-2';
            item.node = details;
            return details;
        }));
        if (!items.length) knowledge.append(text('p', 'Nenhum procedimento no recorte sincronizado.'));
    }

    function bindSearch(field, render) {
        let timer;
        const schedule = event => {
            if (event.isComposing) return;
            clearTimeout(timer);
            timer = setTimeout(render, 120);
        };
        field.addEventListener('input', schedule);
        field.addEventListener('compositionend', schedule);
        field.addEventListener('rancho:quick-search', () => {
            clearTimeout(timer);
            render();
        });
        return () => clearTimeout(timer);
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

    const cancelTicketSearch = bindSearch(element('offline-find-ticket'), renderTickets);
    const cancelKnowledgeSearch = bindSearch(element('offline-find-knowledge'), renderKnowledge);
    element('offline-note-close').addEventListener('click', closeNote);
    noteForm.addEventListener('submit', event => {
        event.preventDefault();
        onNote?.(event, Number(noteForm.dataset.protocol), new FormData(noteForm));
    });

    return {
        render(data) {
            cancelTicketSearch();
            cancelKnowledgeSearch();
            ticketIndex = (data?.tickets || []).map(ticket => ({
                ticket, keyword: normalized(ticket.id + ' ' + ticket.title + ' ' + ticket.status),
            }));
            knowledgeIndex = (data?.knowledge || []).map(article => ({
                article, keyword: normalized(article.title + ' ' + article.body),
            }));
            renderedTickets = null;
            renderedKnowledge = null;
            renderTickets();
            renderKnowledge();
        },
        clear() {
            cancelTicketSearch();
            cancelKnowledgeSearch();
            ticketIndex = [];
            knowledgeIndex = [];
            renderedTickets = null;
            renderedKnowledge = null;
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
