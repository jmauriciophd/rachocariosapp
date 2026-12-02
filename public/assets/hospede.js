'use strict';

const form = document.getElementById('guest-form');
if (form && window.fetch) {
    const button = form.querySelector('button[type="submit"], button:not([type])');
    const error = document.getElementById('guest-error');
    const confirmation = document.getElementById('guest-confirmation');
    const protocol = document.getElementById('guest-protocol');

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (button.disabled) return;
        button.disabled = true;
        error.textContent = '';
        button.textContent = 'Enviando…';
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 30000);

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: { Accept: 'application/json' },
                signal: controller.signal,
                credentials: 'same-origin',
            });
            if (response.status === 419 || response.status === 403) {
                error.textContent = 'A sessão expirou. Copie seu relato e abra novamente o QR code da suíte.';
                return;
            }
            if (response.status === 413) {
                error.textContent = 'O arquivo é muito grande. Use outra foto de até 5 MB ou envie sem anexo.';
                return;
            }
            if (response.status === 429) {
                error.textContent = 'Muitas tentativas. Aguarde um minuto e tente novamente.';
                return;
            }
            if (response.status === 422) {
                const data = await response.json();
                error.textContent = Object.values(data.errors ?? {}).flat().join(' ') || 'Confira os campos do pedido.';
                return;
            }
            if (!response.ok) throw new Error('Envio sem confirmação');
            const data = await response.json();
            if (!Number.isSafeInteger(data.protocol)) throw new Error('Protocolo inválido');

            form.classList.add('d-none');
            protocol.textContent = 'Solicitação recebida. Seu protocolo é #' + data.protocol + '.';
            confirmation.hidden = false;
            confirmation.focus();
        } catch {
            error.textContent = 'O envio ainda não foi confirmado. Confira a conexão e tente novamente nesta tela.';
        } finally {
            clearTimeout(timeout);
            button.textContent = 'Enviar solicitação';
            button.disabled = false;
        }
    });
}
