<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Throwable;

final class DatabaseBackup
{
    private const FILE_PATTERN = '/\Arancho-[0-9]{8}T[0-9]{6}Z-[a-f0-9]{16}\.sql\z/';

    /** @return array{file:string,created_at:string,size:int,sha256:string} */
    public function create(string $folder = ''): array
    {
        $this->validateFolder($folder);
        return $this->locked(function (string $root) use ($folder): array {
            $dir = $this->directory($folder, $root);
            $connection = $this->connection();
            $sql = $this->temporary($dir);
            $manifest = null;
            $finalSql = null;
            try {
                $this->optionFile($root, $connection, function (string $options) use ($connection, $sql): void {
                    $invalid = $this->query($options, $connection['database'],
                        "SELECT COALESCE(SUM(TABLE_TYPE <> 'BASE TABLE' OR COALESCE(ENGINE, '') <> 'InnoDB'), 0)"
                        ." FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()");
                    if ($invalid !== '0') {
                        throw new DatabaseBackupException('O backup consistente requer somente tabelas InnoDB, sem visualizações.');
                    }
                    if ($this->query($options, $connection['database'],
                        "SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'migrations'") !== '1') {
                        throw new DatabaseBackupException('O banco selecionado não contém as tabelas do Rancho.');
                    }

                    $binary = (string) config('rancho-backup.dump_binary');
                    $failure = 'Não foi possível gerar o backup. Confira a ferramenta e as permissões do MySQL.';
                    $version = $this->run([$binary, '--version'], $failure, null, true);
                    $vendorOptions = stripos($version, 'MariaDB') === false ? ['--set-gtid-purged=OFF'] : [];
                    $this->run([
                        $binary, '--defaults-file='.$options,
                        '--single-transaction', '--quick', '--skip-lock-tables', '--skip-add-drop-table',
                        '--skip-add-locks', '--skip-triggers', '--skip-routines', '--skip-events',
                        '--no-tablespaces', '--default-character-set=utf8mb4',
                        ...$vendorOptions, '--result-file='.$sql, $connection['database'],
                    ], $failure);
                });

                clearstatcache(true, $sql);
                $size = @filesize($sql);
                $digest = @hash_file('sha256', $sql);
                if (!$size || $digest === false) {
                    throw new DatabaseBackupException('O MySQL não gerou um arquivo de backup válido.');
                }
                $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
                $file = 'rancho-'.$now->format('Ymd\THis\Z').'-'.bin2hex(random_bytes(8)).'.sql';
                $record = ['file' => $file, 'created_at' => $now->format(DATE_ATOM),
                    'size' => $size, 'sha256' => $digest];
                $manifest = $this->temporary($dir);
                $info = json_encode($record + ['signature' => $this->signature($record)], JSON_THROW_ON_ERROR);
                if (@file_put_contents($manifest, $info) !== strlen($info)
                    || !@rename($sql, $dir.'/'.$file)) {
                    throw new DatabaseBackupException('Não foi possível gravar o backup na pasta autorizada.');
                }
                $finalSql = $dir.'/'.$file;
                // The manifest is committed last: an incomplete export is never offered for restore.
                if (!@rename($manifest, $finalSql.'.json')) {
                    throw new DatabaseBackupException('Não foi possível finalizar o backup.');
                }
                $finalSql = null;
                return $record;
            } finally {
                foreach ([$sql, $manifest, $finalSql] as $temp) {
                    if ($temp !== null && is_file($temp)) {
                        @unlink($temp);
                    }
                }
            }
        });
    }

    /** @return list<array{file:string,created_at:string,size:int,sha256:string}> */
    public function list(string $folder = ''): array
    {
        $dir = $this->directory($folder);
        $records = [];
        foreach (new \FilesystemIterator($dir, \FilesystemIterator::SKIP_DOTS) as $item) {
            $name = $item->getFilename();
            if (!str_ends_with($name, '.sql.json')) {
                continue;
            }
            try {
                $records[] = $this->record($dir, substr($name, 0, -5));
            } catch (DatabaseBackupException) {
                // Never offer unrelated, malformed or incomplete files.
            }
        }
        usort($records, static fn (array $a, array $b) => [$b['created_at'], $b['file']] <=> [$a['created_at'], $a['file']]);
        return $records;
    }

    public function restore(string $file, string $target, string $folder = ''): void
    {
        $this->validateFolder($folder);
        $this->locked(function (string $root) use ($file, $target, $folder): void {
            $connection = $this->connection();
            $username = (string) config('rancho-backup.restore_username');
            $password = (string) config('rancho-backup.restore_password');
            if ($username === '' || $password === ''
                || strcasecmp($username, $connection['username']) === 0) {
                throw new DatabaseBackupException('Configure uma conta MySQL exclusiva para a restauração.');
            }

            // Underscores and percent signs in schema-level grants can act as wildcards.
            if (!preg_match('/\A[A-Za-z][A-Za-z0-9]{1,63}\z/', $target)
                || $target !== config('rancho-backup.restore_database')
                || in_array(strtolower($target), [strtolower($connection['database']), 'mysql',
                    'information_schema', 'performance_schema', 'sys'], true)) {
                throw new DatabaseBackupException('A restauração só pode usar o banco de teste separado configurado no servidor.');
            }
            $dir = $this->directory($folder, $root);
            $record = $this->record($dir, $file);
            $input = @fopen($dir.'/'.$file, 'rb');
            if ($input === false) {
                throw new DatabaseBackupException('Não foi possível abrir o backup selecionado.');
            }
            try {
                $hash = hash_init('sha256');
                if (hash_update_stream($hash, $input) !== $record['size']
                    || !hash_equals($record['sha256'], hash_final($hash)) || !rewind($input)) {
                    throw new DatabaseBackupException('A cópia foi alterada ou está incompleta. A restauração não foi iniciada.');
                }

                $restoreConnection = array_replace($connection, ['username' => $username, 'password' => $password]);
                $this->optionFile($root, $restoreConnection, function (string $options) use ($input, $target): void {
                    $grants = explode("\n", $this->query($options, $target, 'SHOW GRANTS'));
                    $scope = preg_quote($target, '/');
                    $hasTargetGrant = false;
                    foreach ($grants as $grant) {
                        $grant = trim($grant);
                        if (stripos($grant, 'WITH GRANT OPTION') !== false) {
                            throw new DatabaseBackupException('A conta de restauração tem permissões além do banco de teste.');
                        }
                        if (preg_match('/\AGRANT USAGE ON \*\.\* TO /i', $grant)) {
                            continue;
                        }
                        if (!preg_match('/\AGRANT ALL PRIVILEGES ON `?'.$scope.'`?\.\* TO /', $grant)) {
                            throw new DatabaseBackupException('A conta de restauração deve ter acesso apenas ao banco de teste.');
                        }
                        $hasTargetGrant = true;
                    }
                    if (!$hasTargetGrant) {
                        throw new DatabaseBackupException('Conceda à conta exclusiva as permissões apenas no banco de teste.');
                    }
                    $empty = $this->query($options, $target,
                        'SELECT (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE())'
                        .' + (SELECT COUNT(*) FROM information_schema.ROUTINES WHERE ROUTINE_SCHEMA = DATABASE())'
                        .' + (SELECT COUNT(*) FROM information_schema.EVENTS WHERE EVENT_SCHEMA = DATABASE())');
                    if ($empty !== '0') {
                        throw new DatabaseBackupException('O banco de teste precisa estar vazio. Nenhum dado foi sobrescrito.');
                    }

                    $this->run($this->client($options, $target),
                        'A restauração no banco de teste falhou. O banco em uso não foi alterado; verifique a cópia de teste antes de tentar novamente.',
                        $input);
                });
            } finally {
                fclose($input);
            }
        });
    }

    private function record(string $dir, string $file): array
    {
        if (!preg_match(self::FILE_PATTERN, $file)) {
            throw new DatabaseBackupException('Backup inválido ou não encontrado.');
        }
        $path = $dir.'/'.$file;
        $info = $path.'.json';
        if (is_link($path) || is_link($info) || !is_file($path) || !is_file($info) || @filesize($info) > 4096) {
            throw new DatabaseBackupException('O backup está incompleto ou não pertence a esta pasta.');
        }
        $content = @file_get_contents($info, false, null, 0, 4097);
        $data = is_string($content) ? json_decode($content, true) : null;
        if (!is_array($data) || ($data['file'] ?? null) !== $file
            || !is_string($data['created_at'] ?? null) || !is_int($data['size'] ?? null)
            || $data['size'] <= 0 || @filesize($path) !== $data['size']
            || !is_string($data['sha256'] ?? null) || !preg_match('/\A[a-f0-9]{64}\z/', $data['sha256'])
            || !is_string($data['signature'] ?? null) || !hash_equals($this->signature($data), $data['signature'])) {
            throw new DatabaseBackupException('O backup está incompleto ou não foi gerado por esta instalação.');
        }
        unset($data['signature']);
        return $data;
    }

    private function signature(array $record): string
    {
        return hash_hmac('sha256', "rancho.database.backup.v1\n".$record['file']."\n"
            .$record['created_at']."\n".$record['size']."\n".$record['sha256'], app('encrypter')->getKey());
    }

    private function connection(): array
    {
        $config = DB::connection()->getConfig();
        $host = $config['host'] ?? '';
        if (!in_array($config['driver'] ?? '', ['mysql', 'mariadb'], true)
            || !is_string($host) || !in_array(strtolower($host), ['localhost', '127.0.0.1', '::1'], true)
            || !preg_match('/\A[A-Za-z0-9_][A-Za-z0-9_-]{0,63}\z/', (string) ($config['database'] ?? ''))
            || !is_string($config['username'] ?? null) || $config['username'] === '') {
            throw new DatabaseBackupException('O backup requer um banco MySQL/MariaDB local identificado na configuração do Rancho.');
        }
        return $config;
    }

    private function optionFile(string $root, array $connection, callable $callback): mixed
    {
        $file = $this->temporary($root);
        try {
            $socket = (string) ($connection['unix_socket'] ?? '');
            $fields = [
                'user' => $connection['username'], 'password' => (string) ($connection['password'] ?? ''),
                'host' => $connection['host'], 'port' => (string) ($connection['port'] ?? '3306'),
                'protocol' => $socket !== '' ? 'socket' : 'tcp',
            ] + ($socket !== '' ? ['socket' => $socket] : []);
            $contents = "[client]\n";
            foreach ($fields as $key => $value) {
                if (preg_match('/[\x00-\x1F\x7F]/', $value)) {
                    throw new DatabaseBackupException('A configuração do MySQL contém caracteres que a ferramenta de backup não aceita.');
                }
                $contents .= $key.'="'.addcslashes($value, "\\\"")."\"\n";
            }
            if (@file_put_contents($file, $contents) !== strlen($contents)) {
                throw new DatabaseBackupException('Não foi possível preparar o acesso privado ao MySQL.');
            }
            return $callback($file);
        } finally {
            @unlink($file);
        }
    }

    private function client(string $options, string $database): array
    {
        return [(string) config('rancho-backup.client_binary'), '--defaults-file='.$options,
            '--batch', '--skip-column-names', '--raw', '--binary-mode', '--local-infile=0',
            '--default-character-set=utf8mb4', '--database='.$database];
    }

    private function query(string $options, string $database, string $statement): string
    {
        $result = $this->run([...$this->client($options, $database), '--execute='.$statement],
            'Não foi possível validar o banco MySQL. Confira o acesso da conta configurada.', null, true);
        return trim($result);
    }

    private function run(array $command, string $failure, mixed $input = null, bool $read = false): string
    {
        try {
            // Never return raw native diagnostics: they can contain schema data or service details.
            $loginFile = str_starts_with($command[1] ?? '', '--defaults-file=')
                ? substr($command[1], strlen('--defaults-file=')).'.login-disabled' : false;
            $process = new Process($command, base_path(), ['MYSQL_PWD' => false, 'MYSQL_TEST_LOGIN_FILE' => $loginFile],
                $input, max(5, min(3600, (int) config('rancho-backup.timeout'))));
            if (!$read) {
                $process->disableOutput();
            }
            if ($process->run() === 0) {
                return $read ? $process->getOutput() : '';
            }
        } catch (Throwable) {
            // Do not expose the process command in a web exception.
        }
        throw new DatabaseBackupException($failure);
    }

    private function locked(callable $callback): mixed
    {
        $root = $this->directory('');
        $name = $root.'/.rancho-backup.lock';
        if (is_link($name) || (file_exists($name) && !is_file($name))) {
            throw new DatabaseBackupException('A pasta contém um arquivo de controle inválido.');
        }
        $lock = @fopen($name, 'cb');
        if ($lock === false) {
            throw new DatabaseBackupException('Não foi possível reservar a pasta de backup.');
        }
        try {
            @chmod($name, 0600);
            if (!flock($lock, LOCK_EX | LOCK_NB)) {
                throw new DatabaseBackupException('Já existe um backup ou uma restauração em andamento.');
            }
            return $callback($root);
        } finally {
            fclose($lock);
        }
    }

    private function temporary(string $dir): string
    {
        $path = @tempnam($dir, 'rancho-tmp-');
        if ($path === false || !is_file($path)
            || !$this->samePath(dirname($path), $dir) || (PHP_OS_FAMILY !== 'Windows' && !@chmod($path, 0600))) {
            if (is_string($path)) {
                @unlink($path);
            }
            throw new DatabaseBackupException('Não foi possível criar um arquivo temporário privado para o backup.');
        }
        return $path;
    }

    private function validateFolder(string $folder): void
    {
        if ($folder !== '' && (!preg_match('/\A[A-Za-z0-9][A-Za-z0-9_-]{0,49}\z/', $folder)
            || preg_match('/\A(?:con|prn|aux|nul|com[0-9]|lpt[0-9])\z/i', $folder))) {
            throw new DatabaseBackupException('Use apenas letras, números, hífen ou sublinhado no nome da subpasta.');
        }
    }

    private function directory(string $folder, ?string $root = null): string
    {
        $this->validateFolder($folder);
        $default = storage_path('app/private/backups');
        $root ??= config('rancho-backup.root') ?: $default;
        $path = str_replace('\\', '/', $root).($folder !== '' ? '/'.$folder : '');
        $path = rtrim($path, '/');
        if (!preg_match('#\A(?:[A-Za-z]:)?/[^/]#', $path) || str_starts_with($path, '//')
            || preg_match('#(?:^|/)\.{1,2}(?:/|$)|[\x00-\x1F\x7F]#', $path) || str_contains(substr($path, 2), ':')) {
            throw new DatabaseBackupException('A pasta de backup configurada precisa ser um caminho absoluto local.');
        }
        $forbidden = [public_path(), config('rancho-backup.web_root'), $_SERVER['DOCUMENT_ROOT'] ?? null];
        if (PHP_OS_FAMILY === 'Windows') {
            $forbidden[] = dirname(PHP_BINARY, 2).'/htdocs';
            $forbidden[] = dirname(PHP_BINARY, 3).'/htdocs';
        }
        if (!$this->samePath($root, $default)) {
            $forbidden[] = base_path();
        }
        foreach (array_filter($forbidden) as $web) {
            $web = realpath($web) ?: $web;
            if ($this->inside($path, $web)) {
                throw new DatabaseBackupException('Configure uma pasta de backup privada fora da raiz pública ou da raiz web.');
            }
        }

        $remainder = ltrim($path, '/');
        $current = '';
        if (preg_match('/\A[A-Za-z]:\//', $path)) {
            $current = substr($path, 0, 2);
            $remainder = substr($path, 3);
        }
        foreach (explode('/', $remainder) as $part) {
            if ($part === '') {
                throw new DatabaseBackupException('O caminho da pasta de backup precisa estar normalizado.');
            }
            $current .= '/'.$part;
            if (is_link($current) || (!is_dir($current) && !@mkdir($current, 0700) && !is_dir($current))) {
                throw new DatabaseBackupException('Não foi possível criar a pasta privada de backup.');
            }
            $real = realpath($current);
            if ($real === false || !$this->samePath($real, $current)) {
                throw new DatabaseBackupException('A pasta de backup não pode passar por um link, junção ou atalho.');
            }
        }
        if (!is_writable($path)) {
            throw new DatabaseBackupException('A pasta de backup não permite gravação pela conta do Rancho.');
        }
        return $path;
    }

    private function samePath(string $a, string $b): bool
    {
        return $this->normalized($a) === $this->normalized($b);
    }

    private function inside(string $a, string $root): bool
    {
        $a = $this->normalized($a);
        $root = $this->normalized($root);
        return $a === $root || str_starts_with($a, $root.'/');
    }

    private function normalized(string $path): string
    {
        $path = rtrim(str_replace('\\', '/', $path), '/');
        return PHP_OS_FAMILY === 'Windows' ? strtolower($path) : $path;
    }
}
