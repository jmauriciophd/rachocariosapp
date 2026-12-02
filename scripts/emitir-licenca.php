<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

if ($argc !== 4 || !extension_loaded('openssl')) {
    fwrite(STDERR, "Uso: php scripts/emitir-licenca.php INSTALACAO AAAA-MM-DD|--ativacao=AAAA-MM-DD CHAVE-PRIVADA-PEM\n");
    exit(1);
}

[, $installation, $lastDay, $privateKeyPath] = $argv;
$timezone = new DateTimeZone('America/Sao_Paulo');
$activation = str_starts_with($lastDay, '--ativacao=');
$inputDate = $activation ? substr($lastDay, strlen('--ativacao=')) : $lastDay;
$date = DateTimeImmutable::createFromFormat('!Y-m-d', $inputDate, $timezone);
if (!$date || $date->format('Y-m-d') !== $inputDate) {
    fwrite(STDERR, "Informe uma data válida em AAAA-MM-DD.\n");
    exit(1);
}
if ($activation) {
    $date = $date->modify('first day of this month')->modify('+12 months')->modify('last day of this month');
}
if (!preg_match('/\A[a-zA-Z0-9_-]{1,100}\z/', $installation)
    || $date->modify('+1 day')->getTimestamp() <= time()) {
    fwrite(STDERR, "Informe um identificador válido e o último dia de validade em AAAA-MM-DD.\n");
    exit(1);
}

$pem = @file_get_contents($privateKeyPath);
$privateKey = $pem === false ? false : @openssl_pkey_get_private($pem, getenv('RANCHO_SIGNING_PASSPHRASE') ?: '');
if ($privateKey === false) {
    fwrite(STDERR, "Não foi possível carregar a chave privada de emissão.\n");
    exit(1);
}

$payload = json_encode([
    'version' => 1,
    'installation' => $installation,
    'expires_at' => $date->modify('+1 day')->getTimestamp(),
    'serial' => bin2hex(random_bytes(16)),
], JSON_THROW_ON_ERROR);

if (!@openssl_sign($payload, $signature, $privateKey, OPENSSL_ALGO_SHA256)) {
    fwrite(STDERR, "Não foi possível assinar a licença.\n");
    exit(1);
}

echo bin2hex($payload).'.'.bin2hex($signature).PHP_EOL;
