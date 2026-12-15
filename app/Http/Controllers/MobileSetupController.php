<?php

namespace App\Http\Controllers;

final class MobileSetupController
{
    public function show()
    {
        $der = $this->publicCertificate();

        return view('mobile-setup', [
            'fingerprint' => $der === null ? null : strtoupper(implode(':', str_split(hash('sha256', $der), 2))),
        ]);
    }

    public function certificate()
    {
        $der = $this->publicCertificate();
        abort_if($der === null, 404);

        return response($der, 200, [
            'Content-Type' => 'application/x-x509-ca-cert',
            'Content-Disposition' => 'attachment; filename="rancho-ca.cer"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function publicCertificate(): ?string
    {
        $path = storage_path('app/private/rancho-ca.cer');
        if (!extension_loaded('openssl') || !is_file($path) || !is_readable($path)) {
            return null;
        }

        $bytes = @file_get_contents($path, false, null, 0, 16385);
        if ($bytes === false || $bytes === '' || strlen($bytes) > 16384) {
            return null;
        }

        // A single certificate only. Never send original files, PEM bundles or private keys.
        if (str_starts_with(ltrim($bytes), '-----')) {
            if (!preg_match('/\A\s*-----BEGIN CERTIFICATE-----[\r\n]+([A-Za-z0-9+\/=\r\n]+)-----END CERTIFICATE-----\s*\z/', $bytes, $matches)) {
                return null;
            }
            $bytes = base64_decode($matches[1], true);
            if ($bytes === false) {
                return null;
            }
        }

        $pem = "-----BEGIN CERTIFICATE-----\n".chunk_split(base64_encode($bytes), 64, "\n")."-----END CERTIFICATE-----\n";
        $cert = @openssl_x509_read($pem);
        if ($cert === false || !openssl_x509_export($cert, $canonical)) {
            return null;
        }
        $der = base64_decode(str_replace(['-----BEGIN CERTIFICATE-----', '-----END CERTIFICATE-----'], '', $canonical), true);
        if ($der !== $bytes) {
            return null; // Reject trailing bytes and certificate bundles.
        }

        $info = openssl_x509_parse($cert);
        $publicKey = openssl_pkey_get_public($cert);
        if ($info === false || !preg_match('/\bCA:TRUE\b/', $info['extensions']['basicConstraints'] ?? '')
            || ($info['validFrom_time_t'] ?? PHP_INT_MAX) > time() || ($info['validTo_time_t'] ?? 0) <= time()
            || ($info['subject'] ?? null) !== ($info['issuer'] ?? null)
            || $publicKey === false || openssl_x509_verify($cert, $publicKey) !== 1) {
            return null;
        }

        return $der;
    }
}
