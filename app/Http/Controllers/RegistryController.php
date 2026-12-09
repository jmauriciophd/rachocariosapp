<?php

namespace App\Http\Controllers;

use App\Models\AccessProfile;
use App\Models\HotelLocation;
use App\Models\RequestType;
use App\Models\Sector;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use App\Models\User;
use App\Services\Operations;
use App\Services\LoginIdentity;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\URL;

class RegistryController
{
    public function index(Request $request)
    {
        abort_unless($request->user()->canAccessRegistry(), 403);

        $employeeQuery = $request->query('buscar_funcionario');
        $employeeQuery = is_string($employeeQuery) ? mb_substr(trim($employeeQuery), 0, 100) : '';
        $employees = User::query()->employees()
            ->when($employeeQuery !== '', function ($query) use ($employeeQuery) {
                $term = '%'.$employeeQuery.'%';
                $query->where(fn ($match) => $match->whereLike('name', $term)->orWhereLike('nickname', $term));
            })->orderBy('name')->paginate(15, ['*'], 'funcionarios')->withQueryString();
        $locations = HotelLocation::query()->orderBy('name')->paginate(15, ['*'], 'locais')->withQueryString();

        $sectors = Sector::query()->orderBy('name')->get();
        $types = RequestType::query()->with('sector')->orderBy('name')->get();
        $profiles = $this->employeeProfiles($request->user());
        $editableProfiles = AccessProfile::catalog()->reject(fn (AccessProfile $profile) => $profile->base_role === 'gestor');
        $employeeSectors = $request->user()->isAdmin() ? $sectors : $sectors->where('id', $request->user()->sector_id);
        return view('registries', compact('employees', 'locations', 'sectors', 'types', 'profiles', 'editableProfiles', 'employeeQuery', 'employeeSectors'));
    }

    public function employee(Request $request)
    {
        abort_unless($request->user()->allows('users.create'), 403);

        $profiles = $this->employeeProfiles($request->user());
        $profile = $profiles->get(is_string($request->input('role')) ? $request->input('role') : '');
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'role' => ['required', Rule::in($profiles->keys()->all())],
            'phone' => LoginIdentity::phoneRules(),
            'sector_id' => ['required', 'integer', Rule::exists('sectors', 'id')
                ->when(!$request->user()->isAdmin(), fn ($rule) => $rule->where('id', $request->user()->sector_id))],
            'password' => LoginIdentity::passwordRules($profile?->base_role === 'gestor'),
        ], [
            'sector_id.required' => 'Selecione o setor do funcionário.',
            'sector_id.exists' => 'Selecione um setor disponível para o seu perfil.',
            'password.size' => 'A senha deve ter 6 caracteres, com letras e números.',
            'password.regex' => 'A senha deve ter 6 caracteres, com letras e números.',
        ]);

        $data['role'] = $profile->base_role;
        $data['access_profile_key'] = $profile->code === $profile->base_role ? null : $profile->code;
        $data['email'] = Str::uuid().'@conta.rancho.invalid'; // Compatibility with existing users.email constraints.
        $phoneKey = LoginIdentity::phoneKey(LoginIdentity::phone($data['phone']));
        LoginIdentity::ensurePhoneAvailable($phoneKey);

        try {
            $employee = DB::transaction(function () use ($request, $data, $phoneKey) {
                $employee = new User($data);
                $employee->forceFill(['phone_login_key' => $phoneKey])->save();
                LoginIdentity::addNickname($employee);
                Operations::audit($request->user(), 'user.created', $employee->id, ['role' => $employee->role, 'profile' => $employee->profileKey(), 'sector_id' => $employee->sector_id]);
                return $employee;
            });
        } catch (UniqueConstraintViolationException $exception) {
            LoginIdentity::ensurePhoneAvailable($phoneKey);
            throw ValidationException::withMessages(['name' => 'Outro cadastro foi salvo ao mesmo tempo. Tente novamente.']);
        }

        return redirect()->route('registries.index')->with('success', 'Funcionário cadastrado. Apelido de acesso: '.$employee->nickname.'.');
    }

    private function employeeProfiles(User $actor): \Illuminate\Support\Collection
    {
        if ($actor->isAdmin() && $actor->allows('users.roles')) {
            return AccessProfile::catalog();
        }

        return AccessProfile::catalog()->filter(fn (AccessProfile $profile) =>
            in_array($profile->code, ['recepcao', 'tecnico'], true)
            && collect($profile->allowed())->every(fn (string $permission) => $actor->allows($permission)));
    }

    public function location(Request $request)
    {
        abort_unless($request->user()->role === 'gestor', 403);

        $type = $request->validate(['type' => ['required', Rule::in(array_keys(HotelLocation::TYPES))]])['type'];
        $area = HotelLocation::TYPES[$type][1];
        $name = $request->validate([
            'location_name' => ['required', 'string', 'max:100', Rule::unique('hotel_locations', 'name')->where('area', $area)],
        ])['location_name'];

        HotelLocation::create(['name' => $name, 'type' => $type, 'area' => $area]);

        return redirect()->route('registries.index', ['secao' => 'locais'])->with('success', 'Local cadastrado.');
    }

    public function employeeSector(Request $request, User $employee)
    {
        $actor = $request->user();
        abort_unless($actor->canEditEmployee($employee), 403);
        $data = $request->validate([
            'sector_id' => ['required', 'integer', Rule::exists('sectors', 'id')
                ->when(!$actor->isAdmin(), fn ($rule) => $rule->where('id', $actor->sector_id))],
        ]);
        DB::transaction(function () use ($actor, $employee, $data) {
            $target = User::query()->lockForUpdate()->findOrFail($employee->id);
            abort_unless($actor->canEditEmployee($target), 403);
            $previous = $target->sector_id;
            $target->update($data);
            Operations::audit($actor, 'user.sector', $target->id, ['before' => $previous, 'after' => $target->sector_id]);
        });

        return back()->with('success', 'Setor do funcionário atualizado.');
    }

    public function sector(Request $request)
    {
        abort_unless($request->user()->isAdmin(), 403);
        $data = $request->validate(['name' => 'required|string|max:100|unique:sectors']);
        Sector::create($data);

        return back()->with('success', 'Setor cadastrado.');
    }

    public function topic(Request $request, Sector $sector)
    {
        abort_unless($request->user()->allows('settings.notifications'), 403);
        $data = $request->validate([
            'notification_topic' => ['present', 'nullable', 'string', 'max:64', 'regex:/^[A-Za-z0-9_-]+$/', Rule::unique('sectors')->ignore($sector)],
        ]);
        DB::transaction(function () use ($request, $sector, $data) {
            $previous = $sector->notification_topic;
            $sector->update($data);
            Operations::audit($request->user(), 'settings.notifications', $sector->id, ['before' => $previous, 'after' => $sector->notification_topic]);
        });

        return back()->with('success', 'Canal atualizado.');
    }

    public function type(Request $request)
    {
        abort_unless($request->user()->allows('settings.categories'), 403);
        $data = $request->validate([
            'name' => 'required|string|max:100|unique:request_types',
            'sector_id' => 'required|integer|exists:sectors,id',
            'guest_priority' => 'nullable|in:alta',
        ]);
        RequestType::create($data);

        return back()->with('success', 'Tipo de solicitação cadastrado.');
    }

    public function qr(Request $request, HotelLocation $location)
    {
        abort_unless($request->user()->isAdmin(), 403);
        abort_unless($location->area === 'suites', 404);
        $url = URL::signedRoute('guest.show', ['location' => $location]);
        $renderer = new ImageRenderer(new RendererStyle(320, 4), new SvgImageBackEnd());
        $svg = (new Writer($renderer))->writeString($url);
        $qrImage = 'data:image/svg+xml;base64,'.base64_encode($svg);

        return view('qr', compact('location', 'url', 'qrImage'));
    }
}
