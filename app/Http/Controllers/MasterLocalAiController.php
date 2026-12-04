<?php

namespace App\Http\Controllers;

use App\Services\LocalAiAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use RuntimeException;

final class MasterLocalAiController
{
    public function show(Request $request, LocalAiAccess $access)
    {
        abort_unless($access->canManage($request->user()), 403);

        return view('master-local-ai', ['enabled' => $access->enabled(), 'model' => $access->model()]);
    }

    public function update(Request $request, LocalAiAccess $access)
    {
        abort_unless($access->canManage($request->user()), 403);
        $data = $request->validate([
            'enabled' => 'required|boolean',
            'master_password' => 'required|string|max:200',
        ]);
        if (!$access->verifyMasterPassword($data['master_password'])) {
            return redirect()->route('master.local-ai')->withErrors(['master_password' => 'Senha de confirmação Master inválida.']);
        }

        $enabled = (bool) $data['enabled'];
        if ($enabled && $access->model() === '') {
            return redirect()->route('master.local-ai')->withErrors(['enabled' => 'Configure um modelo local do Ollama no servidor antes de ativar.']);
        }

        try {
            $access->setEnabled($enabled);
        } catch (RuntimeException $exception) {
            return redirect()->route('master.local-ai')->withErrors(['enabled' => $exception->getMessage()]);
        }

        Log::channel('rancho_audit')->info('master_local_ai_changed', [
            'user' => $request->user()->id, 'enabled' => $enabled,
        ]);

        return redirect()->route('master.local-ai')->with('success', $enabled ? 'Complemento de IA local ativado.' : 'Complemento de IA local desativado.');
    }
}
