(() => {
    const form = document.getElementById('assistant-chat');
    if (!form) return;
    const message = document.getElementById('assistant-message');
    for (const button of form.querySelectorAll('[data-suggestion]')) {
        button.addEventListener('click', () => {
            message.value = button.dataset.suggestion;
            message.focus();
        });
    }
    message.addEventListener('keydown', event => {
        if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) {
            event.preventDefault();
            form.requestSubmit();
        }
    });
    const Recognition = window.SpeechRecognition || window.webkitSpeechRecognition;
    const record = document.getElementById('assistant-record');
    if (!Recognition) return;
    const speech = new Recognition();
    if (!('processLocally' in speech)) return;
    speech.processLocally = true;
    const status = document.getElementById('assistant-voice-status');
    speech.lang = 'pt-BR';
    speech.onstart = () => { record.disabled = true; status.textContent = 'Ouvindo…'; };
    speech.onend = () => { record.disabled = false; };
    speech.onresult = event => {
        message.value = (message.value + ' ' + event.results[0][0].transcript).trim().slice(0, 2000);
        status.textContent = 'Revise o texto antes de enviar.';
    };
    speech.onerror = () => { status.textContent = 'Ditado indisponível. Você pode digitar a mensagem.'; };
    record.hidden = false;
    record.addEventListener('click', async () => {
        try {
            if (typeof Recognition.available === 'function') {
                const settings = {langs: ['pt-BR'], processLocally: true};
                const state = await Recognition.available(settings);
                if (state !== 'available' && (typeof Recognition.install !== 'function' || !await Recognition.install(settings))) {
                    throw Error('Pacote de voz indisponível');
                }
            }
            speech.start();
        } catch {
            status.textContent = 'Ditado local indisponível. Você pode digitar a mensagem.';
        }
    });
})();
