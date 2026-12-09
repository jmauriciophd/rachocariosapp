<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

final class BackupRoutine
{
    public function __construct(private readonly DatabaseBackup $backup) {}

    public function settings(): array
    {
        $path = $this->path();
        $defaults = ['automatic' => false, 'time' => '02:00', 'folder' => '',
            'last_attempt' => null, 'last_auto_success' => null, 'last_auto_failed' => false];
        if (!is_file($path)) {
            return $defaults;
        }
        $raw = file_get_contents($path);
        if ($raw === false || !is_array($saved = json_decode($raw, true))) {
            throw new RuntimeException('Não foi possível ler a configuração da rotina de backup.');
        }
        return array_replace($defaults, $saved);
    }

    public function configure(bool $automatic, string $time, string $folder): void
    {
        $this->locked(function () use ($automatic, $time, $folder) {
            $state = $this->settings();
            $this->write(array_replace($state, compact('automatic', 'time', 'folder')));
        });
    }

    public function runIfDue(): int
    {
        $now = now('America/Sao_Paulo');
        // No file yet means automation has never been activated.
        if (!is_file($this->path())) {
            return 0;
        }

        $job = $this->locked(function () use ($now) {
            $state = $this->settings();
            if (!$state['automatic'] || $now->format('H:i') < $state['time'] ||
                $state['last_auto_success'] === $now->toDateString() ||
                $now->timestamp - (int) $state['last_attempt'] < 15 * 60) {
                return null;
            }

            $state['last_attempt'] = $now->timestamp;
            $this->write($state);
            return ['folder' => $state['folder'], 'attempt' => $state['last_attempt']];
        });

        if ($job === null) {
            return 0;
        }

        $failed = false;
        try {
            $this->backup->create($job['folder']);
        } catch (Throwable $e) {
            $failed = true;
            Log::warning('rancho.backup.automatic_failed', ['kind' => $e::class]);
        }

        $this->locked(function () use ($job, $failed, $now) {
            $state = $this->settings();
            if ($state['last_attempt'] !== $job['attempt']) {
                return;
            }
            $state['last_auto_failed'] = $failed;
            if (!$failed) {
                $state['last_auto_success'] = $now->toDateString();
            }
            $this->write($state);
        });

        return $failed ? 1 : 0;
    }

    private function path(): string
    {
        return storage_path('app/private/rancho-backup-routine.json');
    }

    private function write(array $state): void
    {
        File::replace($this->path(), json_encode($state, JSON_THROW_ON_ERROR), 0600);
    }

    private function locked(callable $callback): mixed
    {
        $path = $this->path();
        File::ensureDirectoryExists(dirname($path), 0700);
        $lock = @fopen($path.'.lock', 'c');
        if ($lock === false) {
            throw new RuntimeException('Não foi possível reservar a configuração da rotina.');
        }
        try {
            if (!flock($lock, LOCK_EX)) {
                throw new RuntimeException('Não foi possível proteger a configuração da rotina.');
            }
            return $callback();
        } finally {
            fclose($lock);
        }
    }
}
