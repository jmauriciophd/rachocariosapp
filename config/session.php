<?php

return [
    'secure' => env('APP_ENV', 'production') === 'local' ? null : true,
    'http_only' => true,
    'same_site' => 'lax',
    'encrypt' => true,
];
