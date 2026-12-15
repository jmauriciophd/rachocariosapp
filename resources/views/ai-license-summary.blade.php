@php($aiLicense = app(\App\Services\LocalAiAccess::class)->status())
<section class="surface overview-card" aria-labelledby="ai-license-summary-title">
    <h2 class="h5 mb-3" id="ai-license-summary-title">Licenças do Rancho</h2>
    <dl class="row mb-0">
        <dt class="col-sm-3">Sistema</dt>
        <dd class="col-sm-9">
            @if($licencaStatus['expira_em'] ?? null)
                Licença válida até {{ \Illuminate\Support\Carbon::parse($licencaStatus['expira_em'])->format('d/m/Y') }}.
            @else
                Validade não informada.
            @endif
        </dd>
        <dt class="col-sm-3">Atendente IA</dt>
        <dd class="col-sm-9">
            {{ $aiLicense['label'] }}
            @if($aiLicense['mode'] === 'trial')
                <div class="small text-secondary">Início: {{ $aiLicense['trial_started_at'] }}. Fim: {{ $aiLicense['trial_expires_at'] }} (Brasília). Dias restantes: {{ $aiLicense['trial_days_left'] }}.</div>
                <div class="small text-secondary">O teste só pode ser usado enquanto a licença do Rancho estiver ativa.</div>
            @elseif($aiLicense['mode'] === 'contracted')
                <div class="small text-secondary">Sem prazo de avaliação. O complemento depende de uma licença ativa do Rancho.</div>
            @endif
        </dd>
    </dl>
    @if(!$aiLicense['enabled'])
        <p class="small text-secondary mb-0">Os chamados continuam disponíveis no modo manual.</p>
    @endif
</section>
