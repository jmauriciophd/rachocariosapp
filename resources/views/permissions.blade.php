@extends('layout')
@section('title', 'Gerenciamento de permissões')
@section('content')
<h1 class="h2 mb-3">Gerenciamento de permissões</h1>

<section class="mb-4" aria-labelledby="profiles-heading">
    <h2 class="h4" id="profiles-heading">Perfis de acesso</h2>
    <p class="text-secondary">As permissões padrão se aplicam a todos os funcionários com o perfil. As exceções individuais têm prioridade.</p>
    <details class="surface p-3 mb-3">
        <summary class="fw-semibold">Criar perfil</summary>
        <form class="mt-3" method="post" action="{{ route('operations.profiles.create') }}">
            @csrf
            <div class="row g-3 mb-3">
                <label class="col-md-6">Nome do perfil<input class="form-control" name="name" maxlength="100" required></label>
                <label class="col-md-6">Tipo de atuação
                    <select class="form-select" name="base_role" required>
                        <option value="tecnico">Executor</option>
                        <option value="recepcao">Recepção</option>
                        <option value="chefe">Chefe de setor</option>
                    </select>
                </label>
            </div>
            <p class="small text-secondary">O tipo mantém as regras de operação (por exemplo, acesso aos chamados do setor). Marque abaixo o que o perfil pode fazer.</p>
            @include('profile-permission-fields', ['selected' => [], 'administrator' => false])
            <button class="btn btn-primary">Criar perfil</button>
        </form>
    </details>
    @foreach($profiles as $profile)
    <details class="surface p-3 mb-2">
        <summary>{{ $profile->name }} <span class="text-secondary">· {{ count($profile->allowed()) }} permissões padrão</span></summary>
        <form class="mt-3" method="post" action="{{ route('operations.profiles.update', $profile) }}">
            @csrf
            <label class="d-block mb-3">Nome do perfil<input class="form-control" name="name" value="{{ $profile->name }}" maxlength="100" required></label>
            <p class="small text-secondary">Tipo de atuação: {{ \App\Models\User::ROLES[$profile->base_role] }}</p>
            @include('profile-permission-fields', ['selected' => $profile->allowed(), 'administrator' => $profile->code === 'gestor'])
            <button class="btn btn-primary">Salvar perfil</button>
        </form>
    </details>
    @endforeach
</section>

<section aria-labelledby="employees-permissions-heading">
<h2 class="h4" id="employees-permissions-heading">Permissões por funcionário</h2>
<p class="text-secondary">Ao mudar o perfil, confira as permissões marcadas em “Do perfil”. Deixe as duas opções de exceção desmarcadas para usar o padrão.</p>
@forelse($employees as $employee)
<details class="surface p-3 mb-3">
    <summary>{{ $employee->name }} · {{ $employee->profileName() }}</summary>
    @if($employee->isAdmin())
        <p class="mt-3 mb-0">Conta administrativa. Os padrões são editados na seção Perfis de acesso.</p>
    @else
    <form class="mt-3" method="post" data-employee-permissions action="{{ route('operations.permissions.save', $employee) }}">
        @csrf
        <div class="row g-2 mb-3">
            <label class="col-md-6">Perfil
                <select class="form-select" name="role" data-profile-choice>
                    @foreach($profiles as $profile)
                        @continue($profile->base_role === 'gestor')
                        <option value="{{ $profile->code }}" data-permissions="{{ json_encode($profile->allowed()) }}" @selected($profile->code === $employee->profileKey())>{{ $profile->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="col-md-6">Situação
                <select class="form-select" name="active">
                    <option value="1">Ativa</option><option value="0" @selected(!$employee->active)>Desativada</option>
                </select>
            </label>
        </div>
        <div class="table-responsive">
            <table class="table align-middle"><thead><tr><th>Permissão</th><th>Do perfil</th><th>Permitir</th><th>Negar</th></tr></thead>
            <tbody>@foreach(\App\Models\User::PERMISSIONS as $permission => $label)
                @continue($permission === 'users.roles')
                @php($override = ($employee->permission_overrides ?? [])[$permission] ?? null)
                <tr><th scope="row">{{ $label }}</th>
                    <td><input class="form-check-input" type="checkbox" data-profile-default="{{ $permission }}" aria-label="{{ $label }} no perfil" disabled @checked(in_array($permission, $employee->profilePermissions(), true))></td>
                    <td><input class="form-check-input" type="checkbox" name="allow[]" value="{{ $permission }}" aria-label="Permitir {{ $label }}" @checked($override === true)></td>
                    <td><input class="form-check-input" type="checkbox" name="deny[]" value="{{ $permission }}" aria-label="Negar {{ $label }}" @checked($override === false)></td>
                </tr>
            @endforeach</tbody></table>
        </div>
        <button class="btn btn-primary">Salvar permissões</button>
    </form>
    @endif
</details>
@empty
    <p>Nenhum funcionário cadastrado.</p>
@endforelse
{{ $employees->links('pagination::bootstrap-5') }}
</section>
@endsection
@section('scripts')
<script defer src="{{ asset('assets/permission-profiles.js') }}"></script>
@endsection
