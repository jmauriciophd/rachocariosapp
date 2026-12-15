<?php

use App\Services\DatabaseBackup;
use App\Services\DatabaseBackupException;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

if (getenv('RUN_RANCHO_BACKUP_TEST') !== '1' || getenv('APP_ENV') !== 'local'
    || getenv('DB_DATABASE') !== 'ranchobackupsource'
    || getenv('RANCHO_BACKUP_RESTORE_DATABASE') !== 'ranchobackuptarget'
    || getenv('DB_HOST') !== '127.0.0.1' || (int) getenv('DB_PORT') < 10240) {
    throw new RuntimeException('Execute só no servidor local descartável de testes de backup (veja o comentário no arquivo).');
}

// Precondições em um MariaDB local descartável, em porta não padrão:
// ranchobackupsource com a tabela InnoDB migrations e fixture 'original' em backup_test_rows.id = 1;
// usuário fonte limitado ao schema e usuário distinto com ALL PRIVILEGES só no schema
// ranchobackuptarget (vazio), sem GRANT OPTION. Passe as credenciais por variáveis de ambiente.
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$dir = sys_get_temp_dir().'/rancho-backup-test-'.bin2hex(random_bytes(8));
config(['rancho-backup.root' => $dir, 'rancho-backup.web_root' => null]);
$engine = $app->make(DatabaseBackup::class);
$reject = static function (callable $attempt, string $message): void {
    try {
        $attempt();
    } catch (DatabaseBackupException $e) {
        if (!str_contains($e->getMessage(), $message)) {
            throw new RuntimeException('Falha inesperada: '.$e->getMessage());
        }
        return;
    }
    throw new RuntimeException('A operação deveria falhar: '.$message);
};
try {
    $reject(fn () => $engine->create('../public'), 'subpasta');
    $reject(fn () => $engine->list('nul'), 'subpasta');
    if (is_dir($dir)) {
        throw new RuntimeException('Um pedido inválido não deve criar a pasta externa.');
    }
    config(['rancho-backup.web_root' => $dir]);
    $reject(fn () => $engine->create(), 'raiz web');
    config(['rancho-backup.web_root' => null]);

    $backup = $engine->create('Manual_01');
    $file = $dir.'/Manual_01/'.$backup['file'];
    if ($backup['size'] !== filesize($file) || $backup['sha256'] !== hash_file('sha256', $file)
        || $engine->list('Manual_01') !== [$backup] || $engine->list() !== []) {
        throw new RuntimeException('O arquivo, a assinatura ou a separação de pastas ficou incorreta.');
    }
    if (PHP_OS_FAMILY !== 'Windows' && (fileperms($file) & 0777) !== 0600) {
        throw new RuntimeException('O arquivo SQL não é privado.');
    }
    if (symlink($dir.'/Manual_01', $dir.'/Atalho')) {
        $reject(fn () => $engine->list('Atalho'), 'pasta privada');
        unlink($dir.'/Atalho');
    }

    $reject(fn () => $engine->restore($backup['file'], 'ranchobackupsource', 'Manual_01'), 'banco de teste');
    $reject(fn () => $engine->restore('../'.$backup['file'], 'ranchobackuptarget', 'Manual_01'), 'inválido');
    if (getenv('RANCHO_BACKUP_TEST_UNSCOPED_PASSWORD') !== false) {
        $originalRestore = config('rancho-backup');
        config(['rancho-backup.restore_username' => 'restore_unscoped_fixture',
            'rancho-backup.restore_password' => getenv('RANCHO_BACKUP_TEST_UNSCOPED_PASSWORD')]);
        try {
            $reject(fn () => $engine->restore($backup['file'], 'ranchobackuptarget', 'Manual_01'), 'apenas ao banco');
        } finally {
            config(['rancho-backup' => $originalRestore]);
        }
    }

    $original = file_get_contents($file);
    file_put_contents($file, substr_replace($original, $original[0] === '-' ? '+' : '-', 0, 1));
    $reject(fn () => $engine->restore($backup['file'], 'ranchobackuptarget', 'Manual_01'), 'alterada');
    file_put_contents($file, $original);

    config(['database.connections.restore_test' => array_replace(DB::connection()->getConfig(), [
        'database' => 'ranchobackuptarget',
        'username' => config('rancho-backup.restore_username'),
        'password' => config('rancho-backup.restore_password'),
    ])]);
    $target = DB::connection('restore_test');

    DB::table('backup_test_rows')->where('id', 1)->update(['label' => 'after backup']);
    $engine->restore($backup['file'], 'ranchobackuptarget', 'Manual_01');
    if ($target->table('backup_test_rows')->where('id', 1)->value('label') !== 'original'
        || DB::table('backup_test_rows')->where('id', 1)->value('label') !== 'after backup') {
        throw new RuntimeException('A restauração não recuperou a cópia ou alterou o banco fonte.');
    }
    $reject(fn () => $engine->restore($backup['file'], 'ranchobackuptarget', 'Manual_01'), 'precisa estar vazio');

    if (glob($dir.'/rancho-tmp-*') || glob($dir.'/Manual_01/rancho-tmp-*')) {
        throw new RuntimeException('Um arquivo temporário não foi removido.');
    }
    echo "Backup/restore: InnoDB, integridade, pasta privada, restauração isolada e banco fonte preservado.\n";
} finally {
    File::deleteDirectory($dir);
}
