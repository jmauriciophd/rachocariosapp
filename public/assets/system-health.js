'use strict';

(() => {
    const panel = document.getElementById('system-health');
    if (!panel) return;
    const item = name => panel.querySelector('[data-health-' + name + ']');
    const date = value => value ? new Date(value.replace(' ', 'T')).toLocaleString('pt-BR') : 'sem registro';
    const latency = value => value == null ? '' : ' · ' + value + ' ms';
    let refreshing = false;

    async function refresh() {
        if (refreshing || document.hidden) return;
        refreshing = true;
        const start = performance.now();
        try {
            const response = await fetch(panel.dataset.health, {
                headers: {Accept: 'application/json'}, cache: 'no-store', signal: AbortSignal.timeout(10000),
            });
            if (!response.ok) {
                throw new Error([401, 403].includes(response.status) ? 'Entre novamente para consultar a saúde.' : 'Sistema indisponível para checagem.');
            }
            const data = await response.json();
            item('summary').textContent = 'Sistema disponível · ' + Math.round(performance.now() - start) + ' ms · ' + date(data.checked_at);
            item('database').textContent = 'Banco: ' + data.database.status + latency(data.database.latency_ms);
            if (data.ollama && item('ollama')) {
                const test = data.ollama.last_test;
                item('ollama').textContent = data.ollama.status + latency(data.ollama.latency_ms)
                    + (data.ollama.model ? ' · ' + data.ollama.model : '')
                    + (test ? ' · Último teste: ' + (test.ok ? 'sucesso' : 'falha') + latency(test.latency_ms) + ' · ' + date(test.at) : ' · Sem teste registrado');
            }
            const ntfy = data.notifications;
            item('notifications').textContent = ntfy.status
                + (ntfy.pending == null ? '' : ' · Pendentes: ' + ntfy.pending)
                + ' · Aceito pelo ntfy: ' + date(ntfy.last_accepted)
                + ' · Última execução: ' + date(ntfy.last_run)
                + (ntfy.last_run_failures == null ? '' : ' · Falhas nessa execução: ' + ntfy.last_run_failures);
            item('sync').textContent = 'Último chamado confirmado: ' + date(data.sync.last_confirmed)
                + '. Rascunhos permanecem na fila do aparelho.';
        } catch (error) {
            item('summary').textContent = error.message.startsWith('Entre novamente') ? error.message : 'Checagem indisponível. Os indicadores exibidos podem estar desatualizados.';
        } finally {
            refreshing = false;
        }
    }

    const testButton = item('run-test');
    testButton?.addEventListener('click', async () => {
        testButton.disabled = true;
        item('test-result').textContent = 'Testando…';
        try {
            const response = await fetch(panel.dataset.test, {
                method: 'POST',
                headers: {Accept: 'application/json', 'X-CSRF-TOKEN': panel.querySelector('[name="_token"]').value},
                signal: AbortSignal.timeout(45000),
            });
            if (response.status === 429) {
                const seconds = Number(response.headers.get('Retry-After'));
                throw new Error(seconds > 0 ? 'Aguarde ' + seconds + ' s antes de testar de novo.' : 'Limite de testes atingido. Aguarde um minuto.');
            }
            if (response.status === 422) throw new Error('Configure o modelo do Ollama antes de testar.');
            if (!response.ok) throw new Error('Não foi possível executar o teste.');
            const result = await response.json();
            item('test-result').textContent = result.ok ? 'Geração de teste concluída.' : 'Falha na geração de teste.';
            await refresh();
        } catch (error) {
            item('test-result').textContent = error.message;
        } finally {
            testButton.disabled = false;
        }
    });
    item('refresh').addEventListener('click', refresh);
    document.addEventListener('visibilitychange', refresh);
    refresh();
    setInterval(refresh, 30000);
})();
