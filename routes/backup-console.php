<?php

use App\Services\BackupRoutine;
use App\Services\DatabaseBackup;
use App\Services\DatabaseBackupException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;

Artisan::command('rancho:backup {--automatico : Executa apenas se estiver no horário configurado}', function () {
    try {
        $routine = app(BackupRoutine::class);
        if ($this->option('automatico')) {
            return $routine->runIfDue();
        }
        $copy = app(DatabaseBackup::class)->create($routine->settings()['folder']);
        $this->info('Backup salvo: '.$copy['file']);

        return 0;
    } catch (Throwable $e) {
        Log::warning('rancho.backup.cli_failure', ['kind' => $e::class]);
        $this->error($e instanceof DatabaseBackupException ? $e->getMessage() : 'Não foi possível fazer o backup. Verifique a configuração do servidor.');

        return 1;
    }
})->purpose('Cria uma cópia local da base ou executa a rotina diária do Rancho');

Artisan::command('rancho:restaurar {arquivo} {banco} {--pasta= : Subpasta dentro da raiz de backup}', function () {
    $target = (string) config('rancho-backup.restore_database');
    if ($target === '' || !hash_equals($target, $this->argument('banco'))) {
        $this->error('Informe o banco separado que está autorizado no servidor.');
        return 1;
    }
    if (!$this->confirm('Restaurar neste banco separado e vazio? O sistema não mudará o banco em uso.')) {
        return 1;
    }

    try {
        $folder = $this->option('pasta') ?? app(BackupRoutine::class)->settings()['folder'];
        app(DatabaseBackup::class)->restore($this->argument('arquivo'), $target, $folder);
        $this->info('Cópia recuperada. Confira os dados no banco separado antes de qualquer troca de configuração.');
        Log::notice('rancho.backup.cli_restored', ['target' => $target]);
        return 0;
    } catch (Throwable $e) {
        Log::warning('rancho.backup.cli_restore_failure', ['kind' => $e::class]);
        $this->error($e instanceof DatabaseBackupException ? $e->getMessage() : 'Não foi possível restaurar a cópia no banco separado.');
        return 1;
    }
})->purpose('Recupera uma cópia do Rancho em um banco separado e vazio');

Schedule::useCache('file');
Schedule::command('rancho:backup --automatico')->everyMinute();
