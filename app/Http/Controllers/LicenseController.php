<?php

namespace App\Http\Controllers;

use App\Services\RanchoLicense;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class LicenseController
{
    public function show(RanchoLicense $license)
    {
        $status = $license->status();

        return response()->view('license-unavailable', ['message' => $status['mensagem']]);
    }

    public function renew(Request $request, RanchoLicense $license): RedirectResponse
    {
        $data = $request->validate(['codigo_licenca' => 'required|string|max:8192']);
        $license->activate($data['codigo_licenca']);

        return redirect()->route('licenca.show')->with('success', 'Licença ativada.');
    }
}
