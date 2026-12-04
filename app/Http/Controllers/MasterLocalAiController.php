<?php

namespace App\Http\Controllers;

use App\Services\LocalAiAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use RuntimeException;

final class MasterLocalAiController
{
    public function show(Request $request, LocalAiAccess $access)
    {
        abort_unless($access->canManage($request->user()), 403);

        return view('master-local-ai', ['aiLicense' => $access->status(), 'model' => $access->model()]);
    }

    public function update(Request $request, LocalAiAccess $access)
    {
        abort_unless($access->canManage($request->user()), 403);
        $data = $request->validate([
            'mode' => ['required', 'string', Rule::in(array_keys(LocalAiAccess::MODES))],
            'master_password' => 'required|string|max:200',
        ]);
        if (!$access->verifyMasterPassword($data['master_password'])) {
            return redirect()->route('master.local-ai')->withErrors(['master_password' => 'Senha de confirmação Master inválida.']);
        }

        try {
            $access->setMode($data['mode']);
        } catch (RuntimeException $exception) {
            return redirect()->route('master.local-ai')->withErrors(['mode' => $exception->getMessage()]);
        }

        Log::channel('rancho_audit')->info('master_local_ai_changed', [
            'user' => $request->user()->id, 'mode' => $data['mode'],
        ]);

        return redirect()->route('master.local-ai')->with('success', 'Licença da IA atualizada: '.LocalAiAccess::MODES[$data['mode']].'.');
    }
}
