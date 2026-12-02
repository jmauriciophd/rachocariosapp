<?php

return [
    'installation' => env('RANCHO_LICENSE_INSTALLATION', env('APP_ENV') === 'local' ? 'rancho-dev' : ''),
    'public_key' => env('RANCHO_LICENSE_PUBLIC_KEY', storage_path(
        env('APP_ENV') === 'local' ? 'app/rancho-dev-public.pem' : 'app/rancho-license-public.pem'
    )),
    'code' => env('RANCHO_LICENSE_CODE', ''),
];
