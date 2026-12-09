<?php

use App\Services\LoginIdentity;
use Illuminate\Contracts\Console\Kernel;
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

foreach ([['João da Costa', 'joao.da.costa'], ['master', 'usuario.master'], ['9999', 'usuario.9999']] as [$name, $expected]) {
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

echo "Login identity: 19 cases passed.\n";
