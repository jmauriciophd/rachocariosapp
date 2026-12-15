@extends('layout')
@section('title', 'Primeiro acesso pelo celular')
@section('public')
<main class="rancho-setup">
    @include('rancho-mark')
    <header class="rancho-setup-hero">
        @include('icon', ['icon' => 'permissions'])
        <p class="rancho-guide-kicker">Guia do Rancho</p>
        <h1>Primeiro acesso pelo celular</h1>
        <p>Conecte o aparelho à rede autorizada do Rancho e use o endereço HTTPS informado pela equipe de TI.</p>
    </header>
    <section class="rancho-setup-panel" aria-labelledby="rancho-ca-title">
        <h2 id="rancho-ca-title">1. Confira se precisa do certificado</h2>
        <p>Se o endereço abrir sem aviso de segurança, não instale nada. Se a equipe de TI usa uma autoridade certificadora (CA) privada, confirme com ela o arquivo e a impressão digital SHA-256 antes de instalar.</p>
        @if($fingerprint)
            <p><a class="rancho-guide-primary" href="{{ route('mobile.setup.certificate') }}">@include('icon', ['icon' => 'permissions']) Baixar certificado público do Rancho</a></p>
            <p class="rancho-setup-fingerprint"><strong>SHA-256</strong><br><code>{{ $fingerprint }}</code></p>
        @endif
        <p>Se o navegador bloquear o site antes desta tela, peça à TI o arquivo <strong>rancho-ca.cer</strong> por um canal que você já conhece. Não ignore o aviso do navegador e nunca instale arquivos de chave privada.</p>
        <details>
            <summary>Android / Samsung Galaxy</summary>
            <p>Em Configurações, busque por <strong>Certificado de CA</strong>. Em muitos aparelhos o caminho passa por <strong>Segurança e privacidade → Mais configurações de segurança → Instalar do armazenamento</strong>. Selecione <strong>Certificado de CA</strong> e escolha o arquivo confirmado pela TI. Os nomes variam por versão.</p>
        </details>
        <details>
            <summary>iPhone / iPad</summary>
            <p>Abra o arquivo confirmado pela TI e instale o perfil em Ajustes, se solicitado. Se a TI confirmar que é a CA privada correta, vá a <strong>Ajustes → Geral → Sobre → Ajustes de Confiança de Certificados</strong> e habilite a confiança somente para essa CA. <a href="https://support.apple.com/pt-br/102390">Instruções da Apple</a>.</p>
        </details>
    </section>
    <section class="rancho-setup-panel" aria-labelledby="rancho-access-title">
        <h2 id="rancho-access-title">2. Entre e conheça o sistema</h2>
        <p>Reabra o endereço oficial sem avisos. Entre com seu celular ou apelido e senha para ver o guia conforme as permissões da sua conta.</p>
        <a class="rancho-guide-primary" href="{{ route(auth()->check() ? 'tickets.index' : 'login') }}">Ir para o Rancho</a>
    </section>
</main>
@endsection
