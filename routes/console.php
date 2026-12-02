<?php

use App\Models\Sector;
use App\Models\User;
use App\Services\RanchoLicense;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

Artisan::command('hotel:usuario', function () {
    if (!app(RanchoLicense::class)->active()) {
        $this->error('A licença do Rancho dos Canários está indisponível.');
        return 1;
    }

    $data = [
        'name' => $this->ask('Nome'),
        'email' => $this->ask('E-mail de acesso'),
        'role' => $this->choice('Perfil', array_keys(User::ROLES)),
        'password' => $this->secret('Senha (mínimo 12 caracteres)'),
    ];
    $data['email'] = mb_strtolower(trim((string) $data['email']));
    if ($data['role'] !== 'gestor') {
        $sectors = Sector::query()->orderBy('name')->pluck('id', 'name');
        if ($sectors->isEmpty()) {
            $this->error('Cadastre um setor antes de criar uma conta operacional.');
            return 1;
        }
        $data['sector_id'] = $sectors[$this->choice('Setor', $sectors->keys()->all())];
    }
    $validator = Validator::make($data, [
        'name' => 'required|string|max:100',
        'email' => 'required|email|max:190|unique:users',
        'role' => ['required', Rule::in(array_keys(User::ROLES))],
        'sector_id' => 'required_unless:role,gestor|nullable|integer|exists:sectors,id',
        'password' => ['bail', 'required', 'string', 'min:12', 'max:72', function ($attribute, $value, $fail) {
            if (strlen($value) > 72) {
                $fail('A senha deve ter até 72 bytes.');
            }
        }],
    ]);
    if ($validator->fails()) {
        $this->error($validator->errors()->first());
        return 1;
    }

    User::create($validator->validated());
    $this->info('Usuário cadastrado.');
    return 0;
})->purpose('Cadastra uma conta interna do hotel');

Artisan::command('hotel:avisos', function () {
    if (!app(RanchoLicense::class)->active()) {
        $this->error('A licença do Rancho dos Canários está indisponível.');
        return 1;
    }

    $baseUrl = rtrim((string) config('hotel.ntfy_url'), '/');
    if ($baseUrl === '') {
        return 0;
    }

    $failures = Illuminate\Support\Facades\Cache::lock('hotel:avisos', 600)->get(function () use ($baseUrl) {
        $failures = 0;
        $monitor = Illuminate\Support\Facades\Cache::get('rancho.health.ntfy', []);
        $tickets = App\Models\Ticket::query()->with('sector')->whereNull('alerted_at')
            ->where('status', '!=', 'concluida')->whereHas('sector', fn ($query) => $query->whereNotNull('notification_topic'))
            ->oldest()->limit(50)->get();
        foreach ($tickets as $ticket) {
            try {
                $client = Illuminate\Support\Facades\Http::connectTimeout(2)->timeout(5)->withoutRedirecting();
                if ($token = config('hotel.ntfy_token')) {
                    $client = $client->withToken($token);
                }
                $response = $client->post($baseUrl, [
                    'topic' => $ticket->sector->notification_topic,
                    'title' => 'Chamado #'.$ticket->id,
                    'message' => $ticket->location.' · '.App\Models\Ticket::PRIORITIES[$ticket->priority],
                    'click' => route('tickets.show', $ticket),
                ]);
                if (!$response->successful()) {
                    throw new RuntimeException('O servidor de avisos não aceitou a publicação.');
                }
                $monitor['last_accepted'] = now()->toIso8601String();
                $ticket->alerted_at = now();
                $ticket->save();
            } catch (Throwable $exception) {
                $this->warn('Falha ao avisar sobre o chamado #'.$ticket->id.'. Nova tentativa na próxima execução.');
                $failures++;
            }
        }
        $monitor['last_run'] = now()->toIso8601String();
        $monitor['last_run_failures'] = $failures;
        Illuminate\Support\Facades\Cache::forever('rancho.health.ntfy', $monitor);
        return $failures;
    });

    return $failures ? 1 : 0;
})->purpose('Envia novos chamados aos canais locais de seus setores');

Artisan::command('hotel:setup {--validade= : Último dia de validade em AAAA-MM-DD}', function () {
    if (!app()->environment('local') || !extension_loaded('openssl')) {
        $this->error('O setup de desenvolvimento exige APP_ENV=local e a extensão OpenSSL.');
        return 1;
    }

    $installation = (string) config('rancho-license.installation');
    $publicPath = storage_path('app/rancho-dev-public.pem');
    if (!preg_match('/\A[a-zA-Z0-9_-]{1,100}\z/', $installation) || config('rancho-license.public_key') !== $publicPath) {
        $this->error('Defina um identificador de desenvolvimento e use o caminho padrão da chave pública local.');
        return 1;
    }

    $today = \Carbon\CarbonImmutable::today('America/Sao_Paulo');
    $lastDay = $this->option('validade') ?: $today->addMonthsNoOverflow(12)->endOfMonth()->toDateString();
    $end = preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}\z/', $lastDay)
        ? \Carbon\CarbonImmutable::createFromFormat('!Y-m-d', $lastDay, 'America/Sao_Paulo')
        : null;
    if (!$end || $end->toDateString() !== $lastDay || $end->lt($today)) {
        $this->error('Informe uma data futura ou a data de hoje no formato AAAA-MM-DD.');
        return 1;
    }

    if ($this->call('migrate', ['--force' => true]) !== 0) {
        return 1;
    }

    $directory = dirname($publicPath);
    \Illuminate\Support\Facades\File::ensureDirectoryExists($directory);
    $lock = fopen($directory.'/rancho-dev-setup.lock', 'c');
    if (!$lock || !flock($lock, LOCK_EX)) {
        if ($lock) {
            fclose($lock);
        }
        $this->error('Não foi possível reservar os arquivos de desenvolvimento.');
        return 1;
    }

    try {
        $privatePath = $directory.'/rancho-dev-private.pem';
        if (is_file($privatePath)) {
            $key = openssl_pkey_get_private((string) file_get_contents($privatePath));
        } else {
            $key = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_RSA, 'private_key_bits' => 3072]);
            if (!$key || !openssl_pkey_export($key, $privatePem)) {
                throw new RuntimeException('Não foi possível gerar a chave de desenvolvimento.');
            }
            (new \Illuminate\Filesystem\Filesystem)->replace($privatePath, $privatePem, 0600);
        }
        $details = $key ? openssl_pkey_get_details($key) : false;
        if (!$details) {
            throw new RuntimeException('Não foi possível abrir a chave de desenvolvimento.');
        }

        (new \Illuminate\Filesystem\Filesystem)->replace($publicPath, $details['key'], 0644);
        $payload = json_encode([
            'version' => 1,
            'installation' => $installation,
            'expires_at' => $end->addDay()->timestamp,
            'serial' => bin2hex(random_bytes(16)),
        ], JSON_THROW_ON_ERROR);
        if (!openssl_sign($payload, $signature, $key, OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('Não foi possível assinar a licença de desenvolvimento.');
        }

        app(RanchoLicense::class)->activate(bin2hex($payload).'.'.bin2hex($signature), true);
    } finally {
        flock($lock, LOCK_UN);
        fclose($lock);
    }

    $this->info('Licença de desenvolvimento ativa até '.$end->format('d/m/Y').'.');
    return 0;
})->purpose('Executa as migrações e ativa uma licença exclusiva de desenvolvimento');
