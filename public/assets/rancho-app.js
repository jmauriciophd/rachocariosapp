(() => {
    const worker = document.currentScript?.dataset.worker;
    if (worker && 'serviceWorker' in navigator) {
        navigator.serviceWorker.register(worker).catch(error => {
            console.warn('Não foi possível registrar o aplicativo Rancho.', error);
        });
    }

    let installPrompt;
    window.addEventListener('beforeinstallprompt', event => {
        event.preventDefault();
        installPrompt = event;
    });
    window.addEventListener('appinstalled', () => {
        installPrompt = undefined;
        for (const button of document.querySelectorAll('[data-install-app]')) button.hidden = true;
    });
    document.addEventListener('click', async event => {
        if (!event.target.closest('[data-install-app]')) return;
        if (installPrompt) {
            const prompt = installPrompt;
            installPrompt = undefined;
            await prompt.prompt();
        } else {
            window.alert('No iPhone ou iPad, abra no Safari e use Compartilhar → Adicionar à Tela de Início. No Android ou desktop, procure Instalar aplicativo ou Adicionar à tela inicial no menu do navegador.');
        }
    });
})();
