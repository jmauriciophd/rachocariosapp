<?php

return [
    'lifetime' => (int) env('SESSION_LIFETIME', 4320),
    'secure' => env('APP_ENV', 'production') === 'local' ? null : true,
    'http_only' => true,
    'same_site' => 'lax',
    'encrypt' => true,
];
