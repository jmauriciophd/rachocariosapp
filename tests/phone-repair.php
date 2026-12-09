<?php

use App\Models\User;
use App\Services\LoginIdentity;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

config([
    'database.default' => 'repair_test',
    'database.connections.repair_test' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''],
    'hotel.master_email' => 'master@example.test',
]);
$check = static function (bool $ok, string $message): void {
    if (!$ok) {
        throw new RuntimeException($message);
    }
};
$check(Artisan::call('migrate', ['--force' => true]) === 0, 'isolated migrations failed');

$add = static function (string $prefix, string $raw, ?string $key = null): int {
    return DB::table('users')->insertGetId([
        'name' => 'Conta de teste', 'email' => $prefix.'@example.test', 'role' => 'tecnico',
        'password' => password_hash('Ab1234', PASSWORD_BCRYPT), 'active' => true,
        'phone' => $raw, 'phone_login_key' => $key, 'nickname' => $prefix,
    ]);
};
$stored = static fn (int $id) => DB::table('users')->where('id', $id)->first();
$valid = '+55 (61) 99991-0001';
$id = $add('importada', $valid);
$original = $stored($id);
$encrypted = encrypt('61999910002', false);
$existing = $add('valida', $encrypted); // A legacy valid record with no index.
$duplicate = $add('repetida', '61999910002');
$master = $add('master', '61999910003');
$broken = $add('invalida', 'malformed');
$wrongIndex = $add('divergente', '61999910004', LoginIdentity::phoneKey('61999910005'));
$check(User::find($id)->readablePhone() === null, 'unsafe display fallback');
$check(User::find($existing)->readablePhone() === '61999910002', 'valid phones need to display');
$request = \Illuminate\Http\Request::create('/cadastros?secao=funcionarios');
$app->instance('request', $request);
DB::table("users")->where("id", $master)->update(["role" => "gestor"]);
$actor = User::find($master);
auth()->setUser($actor);
$request->setUserResolver(fn () => $actor);
view()->share("errors", new \Illuminate\Support\ViewErrorBag);
$html = (new \App\Http\Controllers\RegistryController)->index($request)->render();
$check(str_contains($html, 'Celular precisa de revisão') && !str_contains($html, '99991-0001'),
    'Cadastros did not display a safe warning');
Artisan::call('hotel:corrigir-telefones', ['--id' => [(string) $id]]);
$check(str_contains(Artisan::output(), 'Revisão manual: 0'), 'ID scope ignored');
Artisan::call('hotel:corrigir-telefones');
$dry = Artisan::output();
$check($stored($id)->phone === $valid && str_contains($dry, 'Reparáveis: 1 | Corrigidos: 0'), $dry);
Artisan::call('hotel:corrigir-telefones', ['--aplicar' => true]);
$output = Artisan::output();
$check(str_contains($output, 'Reparáveis: 1 | Corrigidos: 1 | Revisão manual: 3'), $output);
$after = $stored($id);
$check($after->phone !== $valid && User::find($id)->phone === $valid, 'phone was not encrypted');
$check(LoginIdentity::resolve('61999910001')[0]?->id === $id, 'phone login index did not resolve');
$check($after->password === $original->password && $after->nickname === $original->nickname, 'password/nickname changed');
$check($stored($existing)->phone === $encrypted && $stored($duplicate)->phone === '61999910002', 'duplicate/existing altered');
$check($stored($master)->phone === '61999910003' && $stored($broken)->phone === 'malformed' && $stored($wrongIndex)->phone === '61999910004', 'protected row altered');
$check(!str_contains($output, $valid) && !str_contains($output, '61999910002'), 'output exposed a phone');
Artisan::call('hotel:corrigir-telefones', ['--aplicar' => true]);
$check($stored($id)->phone === $after->phone, 'second run re-encrypted phone');
$edit = \Illuminate\Http\Request::create('/usuarios/'.$broken.'/dados', 'POST', [
    'name' => 'Conta de teste', 'phone' => '61999910006',
]);
$edit->setUserResolver(fn () => $actor);
(new \App\Http\Controllers\OperationsController)->employee($edit, User::find($broken));
$check(User::find($broken)->phone === '61999910006', 'manual correction did not save');
echo "Cadastros, edição manual, simulação, criptografia, login, repetidos e reexecução validados.\n";
