<?php

namespace App\Http\Controllers;

use App\Services\BackupRoutine;
use App\Services\DatabaseBackup;
use App\Services\DatabaseBackupException;
use App\Services\Operations;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

final class BackupController
{
    public function __construct(
        private readonly DatabaseBackup $backup,
        private readonly BackupRoutine $routine,
    ) {}

    public function index(Request $request)
    {
        $this->authorizeBackup($request);
        $settings = $this->routine->settings();
        $data = $request->validate(['pasta' => $this->folderRules()]);
        $folder = $request->has('pasta') ? ($data['pasta'] ?? '') : $settings['folder'];
        $error = null;
        try {
            $copies = $this->backup->list($folder);
        } catch (Throwable $e) {
            $error = $this->explain($e, 'list');
            $copies = [];
        }
        $restoreTarget = (string) config('rancho-backup.restore_database');
        $restoreReady = $restoreTarget !== '' && (string) config('rancho-backup.restore_username') !== ''
            && (string) config('rancho-backup.restore_password') !== '';

        return view('backups', compact('settings', 'folder', 'copies', 'error', 'restoreTarget', 'restoreReady'));
    }

    public function settings(Request $request)
    {
        $this->authorizeBackup($request);
        $data = $request->validate([
            'automatic' => ['required', 'boolean'],
            'time' => ['required', 'date_format:H:i'],
            'folder' => $this->folderRules(),
        ]);
        $folder = $data['folder'] ?? '';
        try {
            $this->routine->configure((bool) $data['automatic'], $data['time'], $folder);
        } catch (Throwable $e) {
            return back()->withErrors(['backup' => $this->explain($e, 'settings')]);
        }
        Operations::audit($request->user(), 'backup.settings', null, [
            'automatic' => (bool) $data['automatic'], 'time' => $data['time'], 'folder' => $folder,
        ]);

        return redirect()->route('backups.index')->with('success', 'Rotina de backup atualizada.');
    }

    public function create(Request $request)
    {
        $this->authorizeBackup($request);
        try {
            $folder = $this->routine->settings()['folder'];
            $copy = $this->backup->create($folder);
        } catch (Throwable $e) {
            return back()->withErrors(['backup' => $this->explain($e, 'create')]);
        }
        Operations::audit($request->user(), 'backup.created', null, ['file' => $copy['file'], 'folder' => $folder]);

        return redirect()->route('backups.index')->with('success', 'Backup salvo na pasta configurada.');
    }

    public function restore(Request $request)
    {
        $this->authorizeBackup($request);
        $data = $request->validate([
            'file' => ['required', 'string', 'max:120', 'regex:/\A[a-zA-Z0-9_-]+\.sql\z/'],
            'folder' => $this->folderRules(),
            'target_confirmation' => ['required', 'string', 'max:64'],
            'password' => ['required', 'string', 'max:255'],
        ]);
        $target = (string) config('rancho-backup.restore_database');
        if ($target === '' || !hash_equals($target, $data['target_confirmation'])) {
            throw ValidationException::withMessages(['target_confirmation' => 'Digite exatamente o nome do banco separado mostrado na tela.']);
        }
        if (!Hash::check($data['password'], $request->user()->password)) {
            throw ValidationException::withMessages(['password' => 'Senha da sua conta incorreta.']);
        }

        $folder = $data['folder'] ?? '';
        Operations::audit($request->user(), 'backup.restore_requested', null, ['file' => $data['file'], 'target' => $target]);
        try {
            $this->backup->restore($data['file'], $target, $folder);
        } catch (Throwable $e) {
            return back()->withErrors(['backup' => $this->explain($e, 'restore')]);
        }
        Operations::audit($request->user(), 'backup.restored', null, ['file' => $data['file'], 'target' => $target]);

        return redirect()->route('backups.index', ['pasta' => $folder])->with('success', 'Cópia restaurada no banco separado. O banco em uso não foi substituído.');
    }

    private function authorizeBackup(Request $request): void
    {
        abort_unless($request->user()->allows('backup.manage'), 403);
    }

    private function folderRules(): array
    {
        return ['nullable', 'string', 'max:48', 'regex:/\A[a-zA-Z0-9][a-zA-Z0-9_-]*\z/',
            'not_regex:/\A(?:con|prn|aux|nul|com[0-9]|lpt[0-9])\z/i'];
    }

    private function explain(Throwable $e, string $operation): string
    {
        Log::warning('rancho.backup.web_failure', ['operation' => $operation, 'kind' => $e::class]);
        return $e instanceof DatabaseBackupException ? $e->getMessage()
            : 'Não foi possível concluir a operação. Verifique a configuração de backup no servidor.';
    }
}
