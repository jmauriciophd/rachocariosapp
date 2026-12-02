@extends('layout')
@section('title', 'Gerenciamento de permissões')
@section('content')
<h1 class="h2">Gerenciamento de permissões</h1>
<p>Deixe os dois campos desmarcados para herdar a permissão do perfil.</p>
@foreach($employees as $employee)
<details class="surface p-3 mb-3">
    <summary>{{ $employee->name }} · {{ \App\Models\User::ROLES[$employee->role] }}</summary>
    @if($employee->isAdmin())
        <p class="mt-3 mb-0">Conta administrativa.</p>
    @else
    <form class="mt-3" method="post" action="{{ route('operations.permissions.save', $employee) }}">
        @csrf
        <div class="row g-2 mb-3">
            <label class="col-md-6">Perfil
                <select class="form-select" name="role">
                    @foreach(\App\Models\User::ROLES as $role => $label)
                        @continue($role === 'gestor')
                        <option value="{{ $role }}" @selected($role === $employee->role)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label class="col-md-6">Situação
                <select class="form-select" name="active">
                    <option value="1">Ativa</option><option value="0" @selected(!$employee->active)>Desativada</option>
                </select>
            </label>
        </div>
        <table class="table align-middle"><thead><tr><th>Permissão</th><th>Permitir</th><th>Negar</th></tr></thead>
        <tbody>@foreach(\App\Models\User::PERMISSIONS as $permission => $label)
            @php($override = ($employee->permission_overrides ?? [])[$permission] ?? null)
            <tr><th scope="row">{{ $label }}</th>
                <td><input class="form-check-input" type="checkbox" name="allow[]" value="{{ $permission }}" aria-label="Permitir {{ $label }}" @checked($override === true)></td>
                <td><input class="form-check-input" type="checkbox" name="deny[]" value="{{ $permission }}" aria-label="Negar {{ $label }}" @checked($override === false)></td>
            </tr>
        @endforeach</tbody></table>
        <button class="btn btn-primary">Salvar permissões</button>
    </form>
    @endif
</details>
@endforeach
{{ $employees->links('pagination::bootstrap-5') }}
@endsection
