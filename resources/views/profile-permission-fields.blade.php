<fieldset class="mb-3">
    <legend class="h6">Permissões padrão</legend>
    <div class="row g-2">
        @foreach(\App\Models\User::PERMISSIONS as $permission => $label)
            @continue($permission === 'users.roles' && !$administrator)
            <div class="col-sm-6 col-lg-4">
                <label class="form-check">
                    <input class="form-check-input" type="checkbox" name="permissions[]" value="{{ $permission }}"
                        @checked(in_array($permission, $selected, true)) @disabled($permission === 'users.roles')>
                    <span class="form-check-label">{{ $label }}@if($permission === 'users.roles') (obrigatório)@endif</span>
                </label>
            </div>
        @endforeach
    </div>
</fieldset>
