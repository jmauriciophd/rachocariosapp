@php
    $guideUser = auth()->user();
    $guideEmployees = $guideUser->isAdmin() || $guideUser->allows('users.create') || $guideUser->allows('users.edit') || $guideUser->allows('users.disable');
    $guideSteps = [
        ['hotel', 'Conheça o Rancho', 'Veja onde abrir e consultar chamados e acompanhar as notificações. O guia mostra só o que está disponível para seu perfil.', null, null],
    ];
    if ($guideUser->allows('tickets.create')) {
        $guideSteps[] = ['plus', 'Abra um chamado', 'Toque em Chamado Manual. Preencha o título, descreva o que aconteceu e anexe uma foto se o seu perfil permitir. Depois toque em Registrar.', route('tickets.intake'), 'Abrir formulário'];
    }
    $guideSteps[] = ['list', 'Encontre um chamado', 'Em Meus chamados, use a pesquisa para localizar o protocolo ou assunto. Toque no chamado para acompanhar o andamento.', route('tickets.mine'), 'Abrir Meus chamados'];
    if ($guideEmployees) {
        $guideSteps[] = ['person', 'Busque pessoas da equipe', 'Em Cadastros → Funcionários, pesquise pelo nome ou apelido. A ficha mostra o perfil e os dados de acesso do funcionário.', route('registries.index', ['secao' => 'funcionarios']).'#busca-funcionarios', 'Buscar funcionários'];
    }
    if ($guideUser->isAdmin() && $guideUser->allows('users.roles')) {
        $guideSteps[] = ['permissions', 'Crie e atribua perfis', 'Em Permissões → Criar perfil, defina o que a função pode fazer. Em Permissões por funcionário, selecione o perfil de cada pessoa.', route('operations.permissions').'#profiles-heading', 'Abrir Permissões'];
    }
    $guideSteps[] = ['bell', 'Veja as notificações', 'Aqui você encontra os avisos dos chamados que tem permissão de ver. Para receber avisos no celular, a equipe precisa ter configurado o canal do seu setor.', route('operations.notices'), 'Abrir notificações'];
    $guideSteps[] = ['inbox', 'Registre sem conexão', 'Em Chamados Off-line, prepare o acesso com o aparelho conectado. Sem rede, seus registros ficam pendentes até a sincronização.', route('mobile.create'), 'Abrir Chamados Off-line'];
@endphp
<div class="rancho-guide-entry">
    <button type="button" class="rancho-guide-launch" data-rancho-guide-open="equipe" hidden>
        @include('icon', ['icon' => 'rules']) <span>Guia do primeiro acesso</span>
    </button>
    <noscript><a href="{{ route('mobile.setup') }}">Guia do primeiro acesso</a></noscript>
</div>
<dialog class="rancho-guide" aria-labelledby="rancho-guide-title" data-rancho-guide="equipe" data-guide-account="{{ $guideUser->id }}">
    <header class="rancho-guide-head">
        <div><p class="rancho-guide-kicker">Rancho dos Canários</p><h2 id="rancho-guide-title">Guia do primeiro acesso</h2></div>
        <button type="button" class="rancho-guide-dismiss" data-guide-dismiss aria-label="Fechar guia">×</button>
    </header>
    <p class="rancho-guide-count" data-guide-count aria-live="polite"></p>
    <progress class="rancho-guide-progress" data-guide-progress aria-label="Progresso do guia" value="1" max="{{ count($guideSteps) }}"></progress>
    @foreach($guideSteps as [$icon, $title, $copy, $url, $action])
    <section class="rancho-guide-step" data-guide-step hidden>
        <span class="rancho-guide-icon">@include('icon', ['icon' => $icon])</span>
        <h3 tabindex="-1">{{ $title }}</h3>
        <p>{{ $copy }}</p>
        @if($url)<a class="rancho-guide-link" data-guide-destination href="{{ $url }}">{{ $action }} <span aria-hidden="true">→</span></a>@endif
    </section>
    @endforeach
    <footer class="rancho-guide-controls">
        <button type="button" class="rancho-guide-secondary" data-guide-back>Voltar</button>
        <button type="button" class="rancho-guide-primary" data-guide-next>Avançar</button>
    </footer>
    <button type="button" class="rancho-guide-skip" data-guide-dismiss>Ver depois</button>
</dialog>
