<?php

use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\Api\AuthController as DeviceAuthController;
use App\Http\Controllers\SystemHealthController;
use App\Http\Controllers\GuestController;
use App\Http\Controllers\RegistryController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\TwoFactorController;
use App\Http\Controllers\TicketAiController;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\LicenseController;
use App\Http\Controllers\MobileSetupController;
use App\Http\Middleware\RequireRanchoLicense;
use App\Http\Controllers\OperationsController;
use App\Http\Controllers\AssistantController;
use App\Http\Controllers\AssistantMcpController;
use App\Http\Controllers\KnowledgeController;
use Illuminate\Support\Str;
use App\Http\Middleware\RanchoSecurity;
use App\Http\Middleware\RequireLocalAi;
use App\Services\LoginIdentity;
use App\Http\Controllers\MasterLocalAiController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

Route::get('/login', fn () => response()->file(public_path('offline-app.html')))->name('mobile.login');
Route::get('/cadastro', fn () => response()->file(public_path('offline-app.html')))->name('mobile.create');
Route::get('/primeiro-acesso', [MobileSetupController::class, 'show'])
    ->withoutMiddleware(RequireRanchoLicense::class)->middleware('throttle:30,1,mobile-setup')->name('mobile.setup');
Route::get('/primeiro-acesso/certificado', [MobileSetupController::class, 'certificate'])
    ->withoutMiddleware(RequireRanchoLicense::class)->middleware('throttle:15,1,mobile-certificate')->name('mobile.setup.certificate');
Route::get('/licenca/renovar', [LicenseController::class, 'show'])->name('licenca.show');
Route::post('/licenca/renovar', [LicenseController::class, 'renew'])
    ->middleware('throttle:8,1,license-renew')->name('licenca.renovar');

Route::middleware(['signed', 'throttle:30,1,guest-tickets'])->group(function () {
    Route::get('/hospede/{location}', [GuestController::class, 'show'])->name('guest.show');
    Route::post('/hospede/{location}/{submission}', [GuestController::class, 'store'])->name('guest.store');
});

Route::middleware('guest')->group(function () {
    Route::view('/entrar', 'login')->name('login');
    Route::post('/entrar', function (Request $request) {
        $data = $request->validate(['login' => 'required|string|max:190', 'password' => 'required|string|max:255']);
        [$user, $resolved] = LoginIdentity::resolve($data['login']);
        $key = LoginIdentity::attemptKey($user, $resolved, (string) $request->ip());

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['login' => 'Limite de tentativas atingido. Aguarde antes de tentar novamente.']);
        }
        if (!LoginIdentity::verify($user, $data['password'])) {
            RateLimiter::hit($key, 900);
            Log::channel('rancho_audit')->notice('login_invalid', ['attempt_key' => $key]);
            throw ValidationException::withMessages(['login' => 'Celular, apelido ou senha inválidos.']);
        }

        RateLimiter::clear($key);
        Auth::getProvider()->rehashPasswordIfRequired($user, ['password' => $data['password']]);
        Auth::login($user);
        $request->session()->put('rancho.credential', $user->webCredentialStamp());
        $request->session()->regenerate();
        $device = Str::random(64);
        $request->session()->put([
            'rancho.device' => hash('sha256', $device.'|'.$request->userAgent()),
            'rancho.activity' => time(),
            'rancho.verified' => false,
        ]);
        Log::channel('rancho_audit')->info('login_password_ok', ['user' => Auth::id()]);
        $admin = Auth::user()->isAdmin();
        if ($admin && !RanchoSecurity::isLocalDevelopment($request)) {
            $response = redirect()->route('rancho.2fa');
        } else {
            $response = redirect()->intended(route(Auth::user()->allows('reports.dashboard') ? 'admin.dashboard' : 'tickets.index'));
        }
        return $response->cookie('rancho_device', $device, 0, null, null, $request->isSecure(), true, false, 'Lax');
    })->name('login.store')->middleware('throttle:30,1,web-login');
});

Route::middleware('auth')->group(function () {
    Route::post('/sair', function (Request $request) {
        DeviceAuthController::revokeWebToken($request);
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    })->block(10, 5)->name('logout');

    Route::get('/verificacao', [TwoFactorController::class, 'show'])->name('rancho.2fa');
    Route::post('/verificacao', [TwoFactorController::class, 'verify'])->middleware('throttle:5,15,web-two-factor')->name('rancho.2fa.verify');
    Route::post('/offline/preparar', [DeviceAuthController::class, 'prepareFromWeb'])
        ->middleware('throttle:10,1,offline-prepare')->block(10, 5)->name('rancho.offline.prepare');
    Route::post('/canario/consulta', [TicketController::class, 'canario'])
        ->middleware([RequireLocalAi::class, 'throttle:20,1,canario-consulta'])->name('canario.query');
    Route::get('/sincronizacao', fn (Request $request) => response()->json(['user' => $request->user()->id, 'token' => csrf_token()]))->name('rancho.sync');
    Route::post('/chamados/ia', TicketAiController::class)->middleware([RequireLocalAi::class, 'throttle:8,1,ai-draft'])->name('tickets.ai');
    Route::get('/relatorio/exportar.csv', [TicketController::class, 'export'])->name('tickets.export');
    Route::get('/relatorio/pdf', [TicketController::class, 'report'])->name('tickets.pdf');

    Route::get('/painel', [AdminDashboardController::class, 'index'])->name('admin.dashboard');
    Route::get('/painel/pesquisa', \App\Http\Controllers\SystemSearchController::class)->name('admin.search');
    Route::get('/painel/saude', [SystemHealthController::class, 'show'])->middleware('throttle:12,1,system-health')->name('admin.health');
    Route::get('/painel/saude/ollama', fn () => redirect()->route('admin.health'))->name('admin.health.test.page');
    Route::post('/painel/saude/ollama', [SystemHealthController::class, 'test'])->middleware([RequireLocalAi::class, 'throttle:2,1,ollama-test'])->name('admin.health.test');
    Route::get('/painel/alertas', [AdminDashboardController::class, 'alerts'])->name('admin.alerts');

    Route::get('/cadastros', [RegistryController::class, 'index'])->name('registries.index');
    Route::post('/cadastros/funcionarios', [RegistryController::class, 'employee'])->name('registries.employee');
    Route::post('/cadastros/locais', [RegistryController::class, 'location'])->name('registries.location');

    Route::post('/cadastros/funcionarios/{employee}/setor', [RegistryController::class, 'employeeSector'])->name('registries.employee-sector');
    Route::post('/cadastros/setores', [RegistryController::class, 'sector'])->name('registries.sector');
    Route::post('/cadastros/setores/{sector}/canal', [RegistryController::class, 'topic'])->name('registries.topic');
    Route::post('/cadastros/tipos', [RegistryController::class, 'type'])->name('registries.type');
    Route::get('/cadastros/locais/{location}/qr', [RegistryController::class, 'qr'])->name('registries.qr');
    Route::get('/aprovacoes', fn () => redirect()->route('tickets.index', ['status' => 'resolvida']))->name('tickets.approvals');
    Route::get('/chamados/{ticket}/foto', [TicketController::class, 'photo'])->name('tickets.photo');
    Route::get('/chamados/{ticket}/fotos/{number}', [TicketController::class, 'photo'])->where('number', '[1-5]')->name('tickets.photos.show');

    Route::get('/painel-master/ia-local', [MasterLocalAiController::class, 'show'])->name('master.local-ai');
    Route::post('/painel-master/ia-local', [MasterLocalAiController::class, 'update'])
        ->middleware('throttle:5,1,master-local-ai')->name('master.local-ai.update');

    Route::middleware(RequireLocalAi::class)->group(function () {
        Route::get('/atendente-ia', [AssistantController::class, 'index'])->name('assistant.index');
        Route::get('/atendente-ia/status', [AssistantController::class, 'status'])->middleware('throttle:15,1,assistant-status')->name('assistant.status');
        Route::get('/atendente-ia/indicadores', [AssistantController::class, 'dashboard'])->name('assistant.dashboard');
        Route::post('/atendente-ia/testar', [AssistantController::class, 'test'])->middleware('throttle:4,1,assistant-test')->name('assistant.test');
        Route::post('/atendente-ia/mensagem', [AssistantController::class, 'message'])->middleware('throttle:12,1,assistant-chat')->name('assistant.message');
        Route::post('/atendente-ia/{turn}/confirmar', [AssistantController::class, 'confirm'])->name('assistant.confirm');
        Route::post('/atendente-ia/{turn}/avaliar', [AssistantController::class, 'rate'])->name('assistant.rate');
        Route::post('/interno/mcp', AssistantMcpController::class)->middleware('throttle:30,1,assistant-mcp')->name('assistant.mcp');
    });
    Route::get('/procedimentos', [KnowledgeController::class, 'index'])->name('knowledge.index');
    Route::post('/procedimentos', [KnowledgeController::class, 'save'])->name('knowledge.save');
    Route::post('/procedimentos/{article}', [KnowledgeController::class, 'save'])->name('knowledge.edit');
    Route::get('/procedimentos/{article}/arquivo', [KnowledgeController::class, 'download'])->name('knowledge.download');

    Route::get('/meus-chamados', [TicketController::class, 'index'])->name('tickets.mine');
    Route::get('/todos-os-chamados', [TicketController::class, 'index'])->name('tickets.all');
    Route::get('/chamados/exportar.csv', [TicketController::class, 'export'])->name('tickets.export.legacy');
    Route::get('/regras-operacionais', [OperationsController::class, 'rules'])->name('operations.rules');
    Route::post('/regras-operacionais/{type}', [OperationsController::class, 'saveRule'])->name('operations.rules.save');
    Route::get('/backups', [BackupController::class, 'index'])->name('backups.index');
    Route::post('/backups/rotina', [BackupController::class, 'settings'])
        ->middleware('throttle:6,1,backup-settings')->name('backups.settings');
    Route::post('/backups/criar', [BackupController::class, 'create'])
        ->middleware('throttle:3,1,backup-create')->name('backups.create');
    Route::post('/backups/restaurar', [BackupController::class, 'restore'])
        ->middleware('throttle:3,5,backup-restore')->name('backups.restore');

    Route::get('/permissoes', [OperationsController::class, 'permissions'])->name('operations.permissions');
    Route::post('/perfis', [OperationsController::class, 'createProfile'])->name('operations.profiles.create');
    Route::post('/perfis/{profile}', [OperationsController::class, 'updateProfile'])->name('operations.profiles.update');
    Route::post('/usuarios/{employee}/dados', [OperationsController::class, 'employee'])->name('operations.employee');
    Route::post('/usuarios/{employee}/senha', [OperationsController::class, 'resetEmployeePassword'])
        ->middleware('throttle:10,1,employee-password-reset')->name('operations.employee.password');
    Route::post('/usuarios/{employee}/situacao', [OperationsController::class, 'active'])->name('operations.employee.active');
    Route::post('/permissoes/{employee}', [OperationsController::class, 'savePermissions'])->name('operations.permissions.save');
    Route::get('/notificacoes', [OperationsController::class, 'notices'])->name('operations.notices');
    Route::get('/notificacoes/contagem', [OperationsController::class, 'noticeCount'])->middleware('throttle:12,1,notice-count')->name('operations.notices.count');
    Route::post('/notificacoes/lidas', [OperationsController::class, 'markNotices'])->name('operations.notices.read');
    Route::post('/chamados/{ticket}/arquivar', [TicketController::class, 'archive'])->name('tickets.archive');
    Route::get('/chamados/{ticket}/anexo/{event}', [TicketController::class, 'attachment'])->whereNumber('event')->name('tickets.attachment');

    Route::get('/', [TicketController::class, 'index'])->name('tickets.index');
    Route::get('/relatorio', [TicketController::class, 'report'])->name('tickets.report');
    Route::get('/chamados/manual', [TicketController::class, 'create'])->name('tickets.intake');
    Route::post('/chamados/manual', [TicketController::class, 'store'])->name('tickets.intake.store');
    Route::get('/chamados/{ticket}/protocolo', [TicketController::class, 'receipt'])->name('tickets.receipt');
    Route::get('/chamados/novo', [TicketController::class, 'create'])->name('tickets.create');
    Route::post('/chamados', [TicketController::class, 'store'])->name('tickets.store');
    Route::get('/chamados/{ticket}', [TicketController::class, 'show'])->name('tickets.show');
    Route::post('/chamados/{ticket}/atualizar', [TicketController::class, 'update'])->name('tickets.update');
    Route::post('/chamados/{ticket}/prioridade', \App\Http\Controllers\TicketPriorityController::class)->name('tickets.importance');
});
