(() => {
    const worker = document.currentScript?.dataset.worker;
    if (worker && 'serviceWorker' in navigator) {
        navigator.serviceWorker.register(worker, {updateViaCache: 'none'}).catch(error => {
            console.warn('Não foi possível registrar o aplicativo Rancho.', error);
        });
    }

    if (matchMedia('(display-mode: standalone)').matches || navigator.standalone === true) {
        for (const button of document.querySelectorAll('[data-install-app]')) button.hidden = true;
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
        if (!window.isSecureContext) {
            window.alert('Para instalar o Rancho, abra o endereço HTTPS oficial com certificado válido. No celular, não use http:// com o IP do computador.');
            return;
        }
        if (installPrompt) {
            const prompt = installPrompt;
            installPrompt = undefined;
            try {
                await prompt.prompt();
                return;
            } catch (error) {
                console.warn('O navegador não abriu o instalador do Rancho.', error);
            }
        }
        window.alert('No iPhone ou iPad, abra no Safari e use Compartilhar → Adicionar à Tela de Início. No Android, abra no Chrome e use ⋮ → Instalar aplicativo ou Adicionar à tela inicial. No computador, procure Instalar aplicativo no menu do navegador.');
    });
})();
