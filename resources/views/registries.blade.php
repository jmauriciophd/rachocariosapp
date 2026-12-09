@extends('layout')
@section('title', 'Cadastros')
@section('content')
@php
    $registryUser = auth()->user();
    $sections = [
        'funcionarios' => ['Funcionários', 'list', $employees->total()],
        'locais' => ['Locais e QR codes', 'room', $locations->total()],
        'setores' => ['Setores', 'settings', $sectors->count()],
        'tipos' => ['Tipos de solicitação', 'check', $types->count()],
    ];
    if (!$registryUser->isAdmin()) {
        unset($sections['locais']);
        if (!$registryUser->allows('users.create') && !$registryUser->allows('users.edit') && !$registryUser->allows('users.disable')) unset($sections['funcionarios']);
        if (!$registryUser->allows('settings.notifications')) unset($sections['setores']);
        if (!$registryUser->allows('settings.categories')) unset($sections['tipos']);
    }
    $fallback = request()->has('locais') && isset($sections['locais']) ? 'locais' : array_key_first($sections);
    $section = request()->query('secao', $fallback);
    $section = is_string($section) && isset($sections[$section]) ? $section : $fallback;
@endphp
<header class="registry-header">
    <h1 class="h2 mb-1">Cadastros</h1>
    <p class="text-secondary mb-0">Gerencie a equipe e organize os locais e serviços do hotel.</p>
</header>
<nav class="registry-nav" aria-label="Seções de cadastros">
    @foreach($sections as $key => [$label, $icon, $count])
        <a class="registry-link" href="{{ route('registries.index', ['secao' => $key]) }}" @if($section === $key) aria-current="page" @endif>
            @include('icon', ['icon' => $icon])
            <span>{{ $label }}</span>
            <span class="registry-count">{{ $count }}</span>
        </a>
    @endforeach
</nav>
<div class="registry-page">
    @if($section === 'funcionarios')
    <section class="registry-section" aria-labelledby="employees-heading">
        @if($registryUser->allows('users.create'))
        <div class="surface registry-form p-3 p-md-4">
            <h2 class="h5 mb-3" id="employees-heading">Novo funcionário</h2>
            <form method="post" action="{{ route('registries.employee') }}" class="d-grid gap-2">
                @csrf
                <label for="name">Nome</label>
                <input class="form-control" id="name" name="name" value="{{ old('name') }}" maxlength="100" required>
                <label for="phone">Celular</label>
                <input class="form-control" id="phone" name="phone" type="tel" value="{{ old('phone') }}" autocomplete="tel" maxlength="25" required>
                <label for="role">Perfil</label>
                <select class="form-select" id="role" name="role" required>
                    <option value="">Selecione</option>
                    @foreach($profiles as $profile)
                        <option value="{{ $profile->code }}" @selected(old('role') === $profile->code)>{{ $profile->name }}</option>
                    @endforeach
                </select>
                <label for="employee-sector">Setor do funcionário</label>
                <select class="form-select" id="employee-sector" name="sector_id" required>
                    <option value="">Selecione</option>
                    @foreach($employeeSectors as $sector)
                        <option value="{{ $sector->id }}" @selected((string) old('sector_id') === (string) $sector->id)>{{ $sector->name }}</option>
                    @endforeach
                </select>
                @if($employeeSectors->isEmpty())
                    <small class="text-secondary">Nenhum setor disponível para este perfil. Peça ao administrador para verificar o vínculo de setor.</small>
                @endif
                <label for="password">Senha</label>
                <input class="form-control" id="password" name="password" type="password" minlength="6" maxlength="72" autocomplete="new-password" aria-describedby="employee-password-help" required>
                <small id="employee-password-help" class="text-secondary">Equipe: 6 caracteres com letras e números. Administrador: de 12 a 72 caracteres.</small>
                <button class="btn btn-primary mt-2" @disabled($employeeSectors->isEmpty())>Cadastrar funcionário</button>
            </form>
        </div>
        @endif
        <div class="surface registry-results p-3 p-md-4">
            <header class="rancho-query-header mb-3">
                <h2 class="h5 mb-0 rancho-query-title" @unless($registryUser->allows('users.create')) id="employees-heading" @endunless>Funcionários cadastrados</h2>
                <form method="get" action="{{ route('registries.index') }}#busca-funcionarios" class="rancho-guide-search rancho-query-search" id="busca-funcionarios" role="search">
                    <input type="hidden" name="secao" value="funcionarios">
                    @include('search-composer', [
                        'searchId' => 'buscar-funcionario',
                        'searchName' => 'buscar_funcionario',
                        'searchLabel' => 'Buscar funcionário',
                        'searchPlaceholder' => 'Nome ou apelido',
                        'searchValue' => $employeeQuery,
                        'searchCompact' => true,
                    ])
                    @if($employeeQuery !== '')<a class="small" href="{{ route('registries.index', ['secao' => 'funcionarios']) }}#busca-funcionarios">Limpar busca</a>@endif
                </form>
            </header>
            <ul class="list-group list-group-flush">
                @forelse($employees as $employee)
                    @php
                        $readablePhone = $employee->readablePhone();
                            $canEditEmployee = $registryUser->canEditEmployee($employee);
                            $canChangeProfile = $registryUser->canChangeEmployeeProfile($employee);
                            $canDisableEmployee = $registryUser->canDisableEmployee($employee);
                            $employeeForm = 'employee-edit-'.$employee->id;
                    @endphp
                    <li class="list-group-item">
                        <strong>{{ $employee->name }}</strong> · {{ $employee->profileName() }}
                        <div class="small text-break">
                            Apelido: {{ $employee->nickname ?? 'Não definido' }}
                            @if($readablePhone !== null) · {{ $readablePhone }} @endif
                            @if($readablePhone === null && $employee->getRawOriginal('phone') !== null)
                                · <span class="text-warning-emphasis">Celular precisa de revisão</span>
                            @elseif(!$employee->phone_login_key)
                                · Acesso por celular não habilitado
                            @endif
                        </div>
                        @if($canEditEmployee)
                            <form method="post" action="{{ route('operations.employee', $employee) }}" id="{{ $employeeForm }}" class="row g-2 mt-1">
                                @csrf
                                <label class="col-12 col-sm-6 col-lg-3">Nome
                                    <input class="form-control" name="name" value="{{ $employee->name }}" maxlength="100" required>
                                </label>
                                <label class="col-12 col-sm-6 col-lg-3">Celular
                                    <input class="form-control" name="phone" type="tel" value="{{ $readablePhone }}" maxlength="25" required>
                                </label>
                                <label class="col-12 col-sm-6 col-lg-3">Perfil
                                    <select name="role" class="form-select" @disabled(!$canChangeProfile)>
                                        @if(!$canChangeProfile || !$editableProfiles->has($employee->profileKey()))
                                            <option value="" selected>{{ $employee->profileName() }}</option>
                                        @endif
                                        @if($canChangeProfile)
                                            @foreach($editableProfiles as $profile)
                                                <option value="{{ $profile->code }}" @selected($employee->profileKey() === $profile->code)>{{ $profile->name }}</option>
                                            @endforeach
                                        @endif
                                    </select>
                                </label>
                                <label class="col-12 col-sm-6 col-lg-3">Setor
                                    <select name="sector_id" class="form-select" required @disabled($employeeSectors->isEmpty())>
                                        <option value="">Selecione</option>
                                        @foreach($employeeSectors as $sector)
                                            <option value="{{ $sector->id }}" @selected((int) $employee->sector_id === (int) $sector->id)>{{ $sector->name }}</option>
                                        @endforeach
                                    </select>
                                </label>
                            </form>
                        @endif
                        @if($canEditEmployee || $canDisableEmployee)
                            <div class="d-flex flex-wrap align-items-start gap-2 mt-2">
                                @if($canDisableEmployee)
                                    <form method="post" action="{{ route('operations.employee.active', $employee) }}">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-secondary" name="active" value="{{ $employee->active ? 0 : 1 }}">{{ $employee->active ? 'Desativar conta' : 'Reativar conta' }}</button>
                                    </form>
                                @endif
                                @if($canEditEmployee)
                                    <button class="btn btn-sm btn-primary" type="submit" form="{{ $employeeForm }}">Salvar</button>
                                @endif
                            </div>
                        @endif
                        @if($canChangeProfile)
                            <details class="mt-2">
                                <summary class="text-primary">Redefinir senha</summary>
                                <form method="post" action="{{ route('operations.employee.password', $employee) }}" class="row g-2 mt-1 align-items-end">
                                    @csrf
                                    <div class="col-12 small text-secondary">Use 6 caracteres, com letras e números. O funcionário precisará entrar novamente.</div>
                                    <label class="col-12 col-sm-5">Nova senha
                                        <input class="form-control" name="password" type="password" minlength="6" maxlength="6" autocomplete="new-password" required>
                                    </label>
                                    <label class="col-12 col-sm-5">Confirmar nova senha
                                        <input class="form-control" name="password_confirmation" type="password" minlength="6" maxlength="6" autocomplete="new-password" required>
                                    </label>
                                    <div class="col-auto"><button class="btn btn-sm btn-outline-primary">Confirmar redefinição</button></div>
                                </form>
                            </details>
                        @endif
                    </li>
                @empty
                    <li class="list-group-item">Nenhum funcionário cadastrado.</li>
                @endforelse
            </ul>
            {{ $employees->links('pagination::bootstrap-5') }}
        </div>
    </section>
    @endif
    @if($section === 'locais')
    <section class="registry-section" aria-labelledby="locations-heading">
        <div class="surface registry-form p-3 p-md-4">
            <h2 class="h5 mb-3" id="locations-heading">Novo local</h2>
            <form method="post" action="{{ route('registries.location') }}" class="d-grid gap-2">
                @csrf
                <label for="location_name">Nome ou identificação</label>
                <input class="form-control" id="location_name" name="location_name" value="{{ old('location_name') }}" maxlength="100" placeholder="Suíte 25 ou Piscina infantil" required>
                <label for="type">Tipo de local</label>
                <select class="form-select" id="type" name="type" required>
                    <option value="">Selecione</option>
                    @foreach(\App\Models\HotelLocation::TYPES as $key => [$label, $area])
                        <option value="{{ $key }}" @selected(old('type') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                <button class="btn btn-primary mt-2">Cadastrar local</button>
            </form>
        </div>
        <div class="surface registry-results p-3 p-md-4">
            <h2 class="h5">Locais cadastrados</h2>
            <ul class="list-group list-group-flush">
                @forelse($locations as $location)
                    <li class="list-group-item d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <span>{{ $location->name }} · {{ \App\Models\HotelLocation::TYPES[$location->type][0] }}</span>
                        @if($location->area === 'suites')<a class="btn btn-sm btn-outline-primary" href="{{ route('registries.qr', $location) }}">Ver QR code</a>@endif
                    </li>
                @empty
                    <li class="list-group-item">Nenhum local cadastrado.</li>
                @endforelse
            </ul>
            {{ $locations->links('pagination::bootstrap-5') }}
        </div>
    </section>
    @endif
    @if($section === 'setores')
    <section class="registry-section" aria-labelledby="sectors-heading">
        <div class="surface p-3 p-md-4">
            <h2 class="h5 mb-3" id="sectors-heading">Novo setor</h2>
            <form method="post" action="{{ route('registries.sector') }}" class="d-grid gap-2 mb-3">@csrf
                <label for="sector-name">Nome do setor</label>
                <input class="form-control" id="sector-name" name="name" value="{{ old('name') }}" maxlength="100" required>
                <button class="btn btn-primary">Cadastrar setor</button>
            </form>
        </div>
        @if($registryUser->allows('settings.notifications'))
        <div class="surface registry-results p-3 p-md-4">
            <h2 class="h5" @unless($registryUser->isAdmin()) id="sectors-heading" @endunless>Canais de avisos por setor</h2>
            @foreach($sectors as $sector)
                <form method="post" action="{{ route('registries.topic', $sector) }}" class="border-top pt-3 mt-3">@csrf
                    <label class="form-label" for="topic-{{ $sector->id }}">Canal ntfy · {{ $sector->name }}</label>
                    <div class="d-flex gap-2">
                        <input class="form-control" id="topic-{{ $sector->id }}" name="notification_topic" value="{{ $sector->notification_topic }}" maxlength="64" placeholder="Opcional">
                        <button class="btn btn-outline-primary">Salvar</button>
                    </div>
                </form>
            @endforeach
        </div>
        @endif
    </section>
    @endif

    @if($section === 'tipos')
    <section class="registry-section" aria-labelledby="types-heading">
        <div class="surface p-3 p-md-4">
            <h2 class="h5 mb-3" id="types-heading">Novo tipo de solicitação</h2>
            @if($registryUser->allows('settings.categories'))
            <form method="post" action="{{ route('registries.type') }}" class="d-grid gap-2 mb-3">@csrf
                <label for="type-name">Nome do serviço</label>
                <input class="form-control" id="type-name" name="name" value="{{ old('name') }}" maxlength="100" required>
                <label for="type-sector">Setor responsável</label>
                <select class="form-select" id="type-sector" name="sector_id" required>
                    <option value="">Selecione</option>
                    @foreach($sectors as $sector)<option value="{{ $sector->id }}" @selected((string) old('sector_id') === (string) $sector->id)>{{ $sector->name }}</option>@endforeach
                </select>
                <label for="type-priority">Disponibilidade no formulário do hóspede</label>
                <select class="form-select" id="type-priority" name="guest_priority">
                    <option value="">Somente equipe interna</option>
                    <option value="alta" @selected(old('guest_priority') === 'alta')>Habilitar com prioridade alta</option>
                </select>
                <button class="btn btn-primary">Cadastrar serviço</button>
            </form>
            @endif
        </div>
        <div class="surface registry-results p-3 p-md-4">
            <h2 class="h5">Tipos cadastrados</h2>
            <ul class="list-group list-group-flush">
                @forelse($types as $type)
                    <li class="list-group-item px-0">{{ $type->name }} · {{ $type->sector->name }}
                        <div class="small text-secondary">{{ $type->guest_priority ? 'Hóspede · Alta prioridade' : 'Somente equipe interna' }}</div>
                    </li>
                @empty
                    <li class="list-group-item">Nenhum tipo cadastrado.</li>
                @endforelse
            </ul>
        </div>
    </section>
    @endif
</div>
@endsection
