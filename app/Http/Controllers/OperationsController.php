<?php

namespace App\Http\Controllers;

use App\Models\AccessProfile;
use App\Models\Ticket;
use App\Models\User;
use App\Services\Operations;
use App\Services\LoginIdentity;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

final class OperationsController
{
    public function permissions(Request $request)
    {
        abort_unless($request->user()->isAdmin() && $request->user()->allows('users.roles'), 403);
        $employees = User::query()->employees()->orderBy('name')->paginate(10);
        $profiles = AccessProfile::catalog();

        return view('permissions', compact('employees', 'profiles'));
    }

    public function createProfile(Request $request)
    {
        $actor = $request->user();
        abort_unless($actor->isAdmin() && $actor->allows('users.roles'), 403);
        $data = $request->validate([
            'name' => 'required|string|max:100|unique:access_profiles,name',
            'base_role' => ['required', Rule::in(['recepcao', 'tecnico', 'chefe'])],
            'permissions' => 'nullable|array',
            'permissions.*' => ['distinct', Rule::in(array_diff(array_keys(User::PERMISSIONS), ['users.roles']))],
        ]);
        DB::transaction(function () use ($actor, $data) {
            $profile = AccessProfile::create([
                'code' => 'perfil_'.strtolower(Str::random(24)),
                'name' => $data['name'], 'base_role' => $data['base_role'],
                'permissions' => array_values($data['permissions'] ?? []),
            ]);
            Operations::audit($actor, 'profile.created', $profile->id, ['after' => $profile->only(['name', 'base_role', 'permissions'])]);
        });

        return redirect()->route('operations.permissions')->with('success', 'Perfil criado. Já pode ser selecionado em Permissões e Cadastros.');
    }

    public function updateProfile(Request $request, AccessProfile $profile)
    {
        $actor = $request->user();
        abort_unless($actor->isAdmin() && $actor->allows('users.roles'), 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('access_profiles')->ignore($profile)],
            'permissions' => 'nullable|array',
            'permissions.*' => ['distinct', Rule::in(array_diff(array_keys(User::PERMISSIONS), ['users.roles']))],
        ]);
        DB::transaction(function () use ($actor, $profile, $data) {
            $current = AccessProfile::query()->lockForUpdate()->findOrFail($profile->id);
            $before = $current->only(['name', 'permissions']);
            $allowed = array_values($data['permissions'] ?? []);
            if ($current->code === 'gestor') {
                $allowed = array_values(array_unique([...$allowed, 'users.roles']));
            }
            $current->update(['name' => $data['name'], 'permissions' => $allowed]);
            Operations::audit($actor, 'profile.updated', $current->id, ['before' => $before, 'after' => $current->only(array_keys($before))]);
        });

        return redirect()->route('operations.permissions')->with('success', 'Permissões padrão do perfil atualizadas.');
    }

    public function savePermissions(Request $request, User $employee)
    {
        $actor = $request->user();
        abort_unless($actor->isAdmin() && $actor->allows('users.roles') && !$employee->isAdmin() && !$employee->isMasterAccount(), 403);
        $profiles = AccessProfile::catalog()->reject(fn (AccessProfile $profile) => $profile->base_role === 'gestor');
        $data = $request->validate([
            'role' => ['required', Rule::in($profiles->keys()->all())],
            'allow' => 'nullable|array', 'allow.*' => [Rule::in(array_diff(array_keys(User::PERMISSIONS), ['users.roles']))],
            'deny' => 'nullable|array', 'deny.*' => [Rule::in(array_diff(array_keys(User::PERMISSIONS), ['users.roles']))],
            'active' => 'required|boolean',
        ]);
        $allow = $data['allow'] ?? [];
        $deny = $data['deny'] ?? [];
        if (array_intersect($allow, $deny)) {
            return back()->withErrors(['permissions' => 'Cada permissão deve ter apenas uma decisão.']);
        }
        $profile = $profiles->get($data['role']);
        DB::transaction(function () use ($actor, $employee, $profile, $data, $allow, $deny) {
            $target = User::query()->lockForUpdate()->findOrFail($employee->id);
            abort_if($target->isAdmin() || $target->isMasterAccount(), 403);
            abort_if($target->active !== (bool) $data['active'] && !$actor->allows('users.disable'), 403);
            if ($profile->base_role === 'chefe') {
                abort_unless($target->sector_id, 422, 'Defina o setor do chefe em Cadastros.');
            }
            $previous = $target->only(['role', 'access_profile_key', 'active', 'permission_overrides']);
            $target->role = $profile->base_role;
            $target->access_profile_key = $profile->code === $profile->base_role ? null : $profile->code;
            $target->active = (bool) $data['active'];
            $target->permission_overrides = array_fill_keys($allow, true) + array_fill_keys($deny, false);
            $target->save();
            if (!$target->active) {
                $target->tokens()->delete();
                $target->setRememberToken(null);
                $target->save();
            }
            Operations::audit($actor, 'user.permissions', $target->id, [
                'before' => $previous, 'after' => $target->only(array_keys($previous)),
            ]);
        });
        return back()->with('success', 'Permissões atualizadas.');
    }

    public function employee(Request $request, User $employee)
    {
        $actor = $request->user();
        abort_unless($actor->canEditEmployee($employee), 403);
        abort_if($request->has('role') && !$actor->canChangeEmployeeProfile($employee), 403);
        $profiles = AccessProfile::catalog()->reject(fn (AccessProfile $profile) => $profile->base_role === 'gestor');
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'phone' => LoginIdentity::phoneRules(),
            'role' => ['sometimes', 'nullable', 'string', Rule::in($profiles->keys()->all())],
            'sector_id' => ['sometimes', 'required', 'integer', Rule::exists('sectors', 'id')
                ->when(!$actor->isAdmin(), fn ($rule) => $rule->where('id', $actor->sector_id))],
        ]);
        $profile = $profiles->get($data['role'] ?? '');
        $phoneKey = LoginIdentity::phoneKey(LoginIdentity::phone($data['phone']));
        LoginIdentity::ensurePhoneAvailable($phoneKey, $employee->id);

        try {
            DB::transaction(function () use ($actor, $employee, $data, $phoneKey, $profile) {
                $target = User::query()->lockForUpdate()->findOrFail($employee->id);
                abort_unless($actor->canEditEmployee($target), 403);
                abort_if($profile !== null && !$actor->canChangeEmployeeProfile($target), 403);
                $before = $target->only(['name', 'role', 'access_profile_key', 'sector_id']);
                $phoneChanged = $target->phone_login_key !== $phoneKey || $target->readablePhone() !== $data['phone'];
                $role = $profile?->base_role ?? $target->role;
                $sectorId = $data['sector_id'] ?? $target->sector_id;
                if ($role === 'chefe' && $sectorId === null) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['sector_id' => 'Selecione um setor para o chefe.']);
                }
                if ($target->getRawOriginal('phone') !== null && $target->readablePhone() === null) {
                    // Discard only the in-memory original so Eloquent won't try to compare it by decrypting it.
                    $target->setRawAttributes(array_replace($target->getAttributes(), ['phone' => null]), true);
                }
                $target->fill(array_intersect_key($data, array_flip(['name', 'phone', 'sector_id'])));
                if ($profile !== null) {
                    $target->role = $profile->base_role;
                    $target->access_profile_key = $profile->code === $profile->base_role ? null : $profile->code;
                }
                $target->forceFill(['phone_login_key' => $phoneKey])->save();
                Operations::audit($actor, 'user.edited', $target->id, [
                    'before' => $before, 'after' => $target->only(array_keys($before)), 'phone_changed' => $phoneChanged,
                ]);
            });
        } catch (UniqueConstraintViolationException $exception) {
            LoginIdentity::ensurePhoneAvailable($phoneKey, $employee->id);
            throw $exception;
        }
        return back()->with('success', 'Dados do usuário atualizados.');
    }

    public function resetEmployeePassword(Request $request, User $employee)
    {
        $actor = $request->user();
        abort_unless($actor->canChangeEmployeeProfile($employee), 403);
        $data = $request->validate([
            'password' => [...LoginIdentity::passwordRules(false), 'confirmed'],
        ], [
            'password.confirmed' => 'As senhas precisam ser iguais.',
            'password.size' => 'Use 6 caracteres, com letras e números.',
            'password.regex' => 'Use 6 caracteres, com letras e números.',
        ]);
        DB::transaction(function () use ($actor, $employee, $data) {
            $target = User::query()->lockForUpdate()->findOrFail($employee->id);
            abort_unless($actor->canChangeEmployeeProfile($target), 403);
            $target->password = $data['password'];
            $target->setRememberToken(null);
            $target->save();
            $target->tokens()->delete();
            Operations::audit($actor, 'user.password_reset', $target->id);
        });
        return back()->with('success', 'Senha redefinida. O funcionário precisa entrar novamente.');
    }

    public function active(Request $request, User $employee)
    {
        $actor = $request->user();
        abort_unless($actor->canDisableEmployee($employee), 403);
        $active = (bool) $request->validate(['active' => 'required|boolean'])['active'];
        DB::transaction(function () use ($actor, $employee, $active) {
            $target = User::query()->lockForUpdate()->findOrFail($employee->id);
            abort_if($target->isAdmin() || $target->isMasterAccount(), 403);
            $before = $target->active;
            $target->active = $active;
            if (!$active) {
                $target->tokens()->delete();
                $target->setRememberToken(null);
            }
            $target->save();
            Operations::audit($actor, 'user.active', $target->id, ['before' => $before, 'after' => $active]);
        });
        return back()->with('success', 'Situação da conta atualizada.');
    }

    public function rules(Request $request)
    {
        $user = $request->user();
        abort_unless(collect(['categories', 'status', 'sla'])->contains(fn ($name) => $user->allows('settings.'.$name)), 403);
        $defaults = ['categories' => Ticket::CATEGORIES, 'status' => Ticket::STATUSES, 'sla' => array_fill_keys(array_keys(Ticket::PRIORITIES), '')];
        return view('operations-rules', compact('defaults'));
    }

    public function saveRule(Request $request, string $type)
    {
        $definitions = ['categories' => Ticket::CATEGORIES, 'status' => Ticket::STATUSES, 'sla' => Ticket::PRIORITIES];
        abort_unless(isset($definitions[$type]) && $request->user()->allows('settings.'.$type), 403);
        $rules = ['settings' => 'required|array'];
        foreach ($definitions[$type] as $key => $label) {
            $rules['settings.'.$key] = $type === 'sla' ? 'nullable|integer|min:1|max:8760' : 'required|string|max:70';
        }
        $new = array_filter(array_intersect_key($request->validate($rules)['settings'], $definitions[$type]), fn ($value) => $value !== null);
        DB::transaction(function () use ($request, $type, $new) {
            $previous = Operations::rules($type);
            Operations::saveRules($type, $new);
            Operations::audit($request->user(), 'settings.'.$type, null, ['before' => $previous, 'after' => $new]);
        });
        return back()->with('success', 'Configuração atualizada.');
    }

    public function notices(Request $request)
    {
        $visible = Ticket::visibleTo($request->user())->select('id');
        $notices = DB::table('operational_notifications')->where('user_id', $request->user()->id)
            ->whereIn('ticket_id', $visible)->latest('id')->paginate(30);
        return view('operational-notifications', compact('notices'));
    }

    public function noticeCount(Request $request)
    {
        $count = DB::table('operational_notifications')->where('user_id', $request->user()->id)
            ->whereIn('ticket_id', Ticket::visibleTo($request->user())->select('id'))->whereNull('read_at')->count();
        return response()->json(['count' => $count]);
    }

    public function markNotices(Request $request)
    {
        DB::table('operational_notifications')->where('user_id', $request->user()->id)
            ->whereNull('read_at')->update(['read_at' => now()]);
        return back()->with('success', 'Notificações marcadas como lidas.');
    }
}
