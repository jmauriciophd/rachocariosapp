<?php

return [
    'canario_pilot' => env('RANCHO_CANARIO_PILOT', false),
    'ollama_model' => env('RANCHO_OLLAMA_MODEL'),
    'master_email' => env('RANCHO_MASTER_EMAIL'),
    'master_password_hash' => env('RANCHO_MASTER_PASSWORD_HASH'),
    'ntfy_url' => env('HOTEL_NTFY_URL'),
    'ntfy_token' => env('HOTEL_NTFY_TOKEN'),
];
