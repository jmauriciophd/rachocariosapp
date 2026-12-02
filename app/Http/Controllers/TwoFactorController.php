<?php

namespace App\Http\Controllers;

use App\Services\RanchoTotp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use PragmaRX\Google2FA\Google2FA;

class TwoFactorController
{
    public function show(Request $request, Google2FA $totp)
    {
        abort_unless($request->user()->isAdmin(), 403);
        if ($request->session()->get('rancho.verified')) {
            return redirect()->route($request->user()->allows('reports.dashboard') ? 'admin.dashboard' : 'tickets.index');
        }
        $secret = null;
        if (!$request->user()->totp_secret) {
            $secret = $request->session()->get('rancho.enroll') ?: $totp->generateSecretKey(32);
            $request->session()->put('rancho.enroll', $secret);
        }
        return view('two-factor', compact('secret'));
    }

    public function verify(Request $request, RanchoTotp $totp)
    {
        abort_unless($request->user()->isAdmin(), 403);
        $code = $request->validate(['code' => 'required|digits:6'])['code'];
        $verified = $totp->verify($request->user(), $code, $request->session()->get('rancho.enroll'));
        if (!$verified) {
            Log::channel('rancho_audit')->notice('totp_invalid', ['user' => $request->user()->id]);
            throw ValidationException::withMessages(['code' => 'Código inválido ou já usado. Tente um código novo.']);
        }
        $request->session()->forget('rancho.enroll');
        $request->session()->regenerate();
        $request->session()->put('rancho.verified', true);

        return redirect()->intended(route($request->user()->allows('reports.dashboard') ? 'admin.dashboard' : 'tickets.index'));
    }
}
