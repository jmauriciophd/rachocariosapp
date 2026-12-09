<?php

use App\Models\User;
use App\Services\LoginIdentity;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

foreach ([
    ['9999-9999', '99999999'],
    ['(61) 99876-5432', '61998765432'],
    ['+55 (61) 99876-5432', '61998765432'],
    ['(55) 99876-5432', '55998765432'],
    ['6199876-5432', '61998765432'],
    ['+1 123456789', null],
    ['99999-A999', null],
    ['9999', null],
] as [$input, $expected]) {
    if (LoginIdentity::phone($input) !== $expected) {
        throw new RuntimeException('Unexpected phone normalization: '.$input);
    }
}

foreach ([
    ['João Silva', 'joaos'], ['José Silva Sousa', 'joses'],
    ['João Pinto', 'joaop'], ['João da Costa', 'joaoc'],
    ['Ana Lima', 'ana'], ['Ana Lima Costa', 'anac'], ['Ana Lúcia', 'ana'],
    ['Érica', 'erica'], ['Ana-Maria de Sousa', 'anamarias'],
    ['master', 'usuario'], ['9999', 'usuario'], ['Admin Silva', 'silva'],
    [str_repeat('a', 30).' Silva', 'silva'],
] as [$name, $expected]) {
    if (LoginIdentity::nickname($name) !== $expected) {
        throw new RuntimeException('Unexpected nickname generation: '.$name);
    }
}

foreach ([
    ['Ab1234', false, true], ['Ab123', false, false], ['Ab12345', false, false],
    ['123456', false, false], ['abcdef', false, false], ['A@1234', false, false],
    ['Ab1234', true, false], ['Senha-Forte!29', true, true],
] as [$password, $admin, $valid]) {
    if (Validator::make(['password' => $password], ['password' => LoginIdentity::passwordRules($admin)])->passes() !== $valid) {
        throw new RuntimeException('Unexpected password validation outcome.');
    }
}

// Force an isolated database, regardless of the project's .env.
config([
    'database.default' => 'nickname_test',
    'database.connections.nickname_test' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''],
    'hotel.master_email' => 'master@example.test',
]);
$app->make(Kernel::class)->call('migrate', ['--database' => 'nickname_test', '--force' => true]);
if (!DB::getSchemaBuilder()->hasColumn('users', 'nickname')) {
    throw new RuntimeException('The nickname test migration did not complete.');
}

$persist = static function (string $name, string $email, ?string $oldNickname = null): User {
    $user = new User(['name' => $name, 'email' => $email, 'password' => 'Pr0va1', 'role' => 'tecnico']);
    $user->forceFill(['active' => true, 'nickname' => $oldNickname])->save();
    LoginIdentity::addNickname($user);
    return $user->refresh();
};

$legacy = $persist('João da Silva', 'legacy@example.test', 'joao.da.silva');
$first = $persist('João Silva', 'first@example.test');
$second = $persist('João Silva', 'second@example.test');
$third = $persist('João Souza', 'third@example.test');
$master = $persist('Maurício Gomes', 'master@example.test');
if ($master->nickname !== null || LoginIdentity::resolve('master')[0]?->id !== $master->id) {
    throw new RuntimeException('The reserved master login changed.');
}
foreach ([
    [$legacy, 'joao.da.silva'], [$first, 'joaos'], [$second, 'joaos2'], [$third, 'joaos3'],
] as [$user, $nickname]) {
    [$resolved, $identifier] = LoginIdentity::resolve(strtoupper($nickname));
    if ($user->nickname !== $nickname || $resolved?->id !== $user->id || !LoginIdentity::verify($resolved, 'Pr0va1')) {
        throw new RuntimeException('Nickname did not resolve to the expected account: '.$nickname);
    }
}

echo "Login identity: normalization, legacy login, master, homonyms and unique collisions passed.\n";
