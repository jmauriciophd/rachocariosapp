<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Models\User;
use App\Services\Operations;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

final class OperationsController
{
    public function permissions(Request $request)
    {
        abort_unless($request->user()->isAdmin() && $request->user()->allows('users.roles'), 403);
        $employees = User::orderBy('name')->paginate(10);
        return view('permissions', compact('employees'));
    }

    public function savePermissions(Request $request, User $employee)
    {
        $actor = $request->user();
        abort_unless($actor->isAdmin() && $actor->allows('users.roles') && !$employee->isAdmin(), 403);
        $data = $request->validate([
            'role' => ['required', Rule::in(['recepcao', 'tecnico', 'chefe'])],
            'allow' => 'nullable|array', 'allow.*' => [Rule::in(array_keys(User::PERMISSIONS))],
            'deny' => 'nullable|array', 'deny.*' => [Rule::in(array_keys(User::PERMISSIONS))],
            'active' => 'required|boolean',
        ]);
        $allow = $data['allow'] ?? [];
        $deny = $data['deny'] ?? [];
        if (array_intersect($allow, $deny)) {
            return back()->withErrors(['permissions' => 'Cada permissão deve ter apenas uma decisão.']);
        }
        DB::transaction(function () use ($actor, $employee, $data, $allow, $deny) {
            $target = User::query()->lockForUpdate()->findOrFail($employee->id);
            abort_if($target->isAdmin(), 403);
            abort_if($target->active !== (bool) $data['active'] && !$actor->allows('users.disable'), 403);
            if ($data['role'] === 'chefe') {
                abort_unless($target->sector_id, 422, 'Defina o setor do chefe em Cadastros.');
            }
            $previous = $target->only(['role', 'active', 'permission_overrides']);
            $target->role = $data['role'];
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
        abort_unless($actor->allows('users.edit') && (!$employee->isAdmin() || $actor->id === $employee->id), 403);
        $request->merge(['email' => is_string($request->input('email')) ? mb_strtolower($request->input('email')) : null]);
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => ['required', 'email', 'max:190', Rule::unique('users')->ignore($employee)],
        ]);
        DB::transaction(function () use ($actor, $employee, $data) {
            $before = $employee->only(array_keys($data));
            $employee->update($data);
            Operations::audit($actor, 'user.edited', $employee->id, ['before' => $before, 'after' => $data]);
        });
        return back()->with('success', 'Dados do usuário atualizados.');
    }

    public function active(Request $request, User $employee)
    {
        $actor = $request->user();
        abort_unless($actor->allows('users.disable') && !$employee->isAdmin() && $actor->id !== $employee->id, 403);
        $active = (bool) $request->validate(['active' => 'required|boolean'])['active'];
        DB::transaction(function () use ($actor, $employee, $active) {
            $target = User::query()->lockForUpdate()->findOrFail($employee->id);
            abort_if($target->isAdmin(), 403);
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
