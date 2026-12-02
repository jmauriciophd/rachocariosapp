<?php

namespace App\Http\Controllers;

use App\Models\AssistantSetting;
use App\Models\AssistantTurn;
use App\Services\AssistantProvider;
use App\Services\AssistantTools;
use App\Services\DocumentText;
use App\Services\Operations;
use App\Services\TicketOpening;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

final class AssistantController
{
    public function index(Request $request, AssistantProvider $provider)
    {
        $conversation = $this->conversation($request);
        $turns = AssistantTurn::where('user_id', $request->user()->id)->where('conversation_id', $conversation)
            ->latest('id')->limit(40)->get()->reverse();
        $conversations = AssistantTurn::where('user_id', $request->user()->id)
            ->selectRaw('conversation_id, MAX(created_at) AS last_message')->groupBy('conversation_id')->orderByDesc('last_message')->limit(20)->get();
        $results = $turns->flatMap(fn ($turn) => $turn->results ?? []);
        $ticketIds = $results->pluck('protocol')->filter()->merge($turns->pluck('ticket_id')->filter())->unique();
        $articleIds = $results->pluck('id')->filter()->unique();
        $visible = \App\Models\Ticket::visibleTo($request->user())->whereIn('id', $ticketIds)->pluck('id')->flip();
        $published = \App\Models\KnowledgeArticle::where('published', true)->whereIn('id', $articleIds)->pluck('id')->flip();
        $settings = $provider->settings();
        return view('assistant', compact('turns', 'conversation', 'conversations', 'settings', 'visible', 'published'));
    }

    private function conversation(Request $request): string
    {
        $value = $request->input('conversation');
        return is_string($value) && Str::isUuid($value) ? $value : (string) Str::uuid();
    }

    public function status(AssistantProvider $provider)
    {
        return response()->json([
            'available' => $provider->available(),
            'legacy_available' => $provider->available(new AssistantSetting([
                'provider' => 'ollama', 'model' => config('hotel.ollama_model') ?? '',
            ])),
        ]);
    }

    public function message(Request $request, AssistantTools $tools, AssistantProvider $provider, DocumentText $extractor)
    {
        $user = $request->user();
        $data = $request->validate([
            'message' => 'required|string|max:2000', 'intent' => 'nullable|in:auto,open,lookup,mine,note,close,knowledge',
            'protocol' => 'nullable|integer|min:1|max:9007199254740991',
            'document' => 'nullable|file|max:5120|extensions:pdf,docx,xlsx,txt,csv|mimes:pdf,docx,xlsx,txt,csv',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);
        $question = trim($data['message']);
        $conversation = $this->conversation($request);
        $protocol = $data['protocol'] ?? null;
        if (!$protocol && preg_match('/(?:#\s*|\bprotocolo\s+|\bchamado\s+#?)([0-9]{1,15})\b/ui', $question, $match)) {
            $protocol = (int) $match[1];
        }
        $intent = $data['intent'] ?? 'auto';
        if ($intent === 'auto') {
            $intent = match (true) {
                (bool) preg_match('/\bmeus chamados\b/ui', $question) => 'mine',
                (bool) preg_match('/\b(encerrar|concluir|fechar)\b/ui', $question) && !preg_match('/^como\b/ui', $question) => 'close',
                (bool) preg_match('/\b(registrar|anotar)\b.{0,35}\b(andamento|visita|atualização)\b/ui', $question) => 'note',
                (bool) preg_match('/^como\b/ui', $question) => 'knowledge',
                $protocol !== null => 'lookup',
                $request->hasFile('photo') || (bool) preg_match('/\b(abrir|não funciona|não está funcionando|quebrou|vazamento|não liga|defeito)\b/ui', $question) => 'open',
                default => 'knowledge',
            };
        }
        if (!$protocol && in_array($intent, ['note', 'close'], true)) {
            $protocol = AssistantTurn::where('user_id', $user->id)->where('conversation_id', $conversation)
                ->whereNotNull('ticket_id')->latest('id')->value('ticket_id');
        }
        $pending = null;
        $answer = '';
        $tool = null;
        $items = [];
        if ($intent === 'open') {
            abort_unless($user->allows('tickets.create'), 403);
            $proposal = json_decode($provider->answer($question, true) ?? '', true);
            $proposal = is_array($proposal) ? $proposal : [];
            $title = is_string($proposal['title'] ?? null) ? mb_substr(trim($proposal['title']), 0, 150) : mb_substr($question, 0, 150);
            $description = is_string($proposal['description'] ?? null) ? trim($proposal['description']) : $question;
            $location = is_string($proposal['location'] ?? null) ? mb_substr($proposal['location'], 0, 100) : '';
            $category = is_string($proposal['category'] ?? null) ? mb_substr($proposal['category'], 0, 50) : '';
            $priority = is_string($proposal['priority'] ?? null) ? mb_substr($proposal['priority'], 0, 50) : '';
            $pending = ['action' => 'open', 'title' => $title ?: mb_substr($question, 0, 150),
                'description' => mb_substr(trim($description.($location ? "\nLocal informado: ".$location : '')), 0, 2000)];
            if ($request->hasFile('photo') && $user->role !== 'recepcao') {
                $pending['photo'] = $request->file('photo')->store('assistente-rascunhos', 'local');
            }
            $answer = 'Revise o rascunho e confirme para encaminhar à triagem.';
            if ($category || $priority) {
                $answer .= "\nSugestões para triagem: categoria ".($category ?: 'a avaliar').' · prioridade '.($priority ?: 'a avaliar').'.';
            }
            $tool = 'open_ticket';
            $protocol = null;
        } elseif ($intent === 'mine') {
            $items = $tools->mine($user)->all();
            $answer = $items ? 'Chamados abertos atribuídos a você.' : 'Você não tem chamados abertos atribuídos.';
            $tool = 'get_ticket';
            $protocol = null;
        } elseif (in_array($intent, ['lookup', 'note', 'close'], true)) {
            $ticket = $protocol ? \App\Models\Ticket::visibleTo($user)->with('assignee')->find($protocol) : null;
            if (!$ticket) {
                $protocol = null;
                $answer = 'Informe um protocolo que esteja disponível para a sua conta.';
            } else {
                $items = [$tools->summary($ticket)];
                $tool = 'get_ticket';
                $answer = 'Dados do chamado.';
                if ($intent === 'note' && $user->allows('tickets.edit') && $ticket->assignee_id === $user->id &&
                    !$ticket->triage_required && in_array($ticket->status, ['aguardando', 'andamento'], true)) {
                    $pending = ['action' => 'anotar', 'note' => $question];
                    $answer = 'Revise o andamento e confirme a gravação.';
                    $tool = 'update_ticket';
                } elseif ($intent === 'close' && $user->allows('tickets.close') && $user->managesSector($ticket) && $ticket->status === 'resolvida') {
                    $pending = ['action' => 'aprovar'];
                    $answer = 'Confirme a aprovação da resolução e o encerramento.';
                    $tool = 'update_ticket';
                } elseif ($intent !== 'lookup') {
                    $answer = 'Sua permissão ou a etapa atual do chamado não permite essa ação.';
                }
            }
        } else {
            $tool = 'knowledge_search';
            $articles = $tools->search($question);
            $items = $articles->concat($tools->searchTickets($user, $question))->all();
            $answer = $items ? 'Encontrei estes resultados no Rancho.' : 'A busca não encontrou uma fonte interna para esta pergunta.';
            if ($request->hasFile('document')) {
                try {
                    $text = $extractor->extract($request->file('document'));
                    $answer .= $text ? "\n\nTrecho do documento enviado:\n".mb_substr($text, 0, 1600) : "\nNão foi encontrado texto no arquivo.";
                } catch (\Throwable) {
                    $answer .= "\nNão consegui ler o documento.";
                }
            }
            if ($provider->settings()->provider === 'ollama' && $articles->isNotEmpty()) {
                $context = $articles->map(fn ($row) => $row['title'].":\n".$row['excerpt'])->implode("\n\n");
                $reply = $provider->answer("Pergunta:\n".$question."\n\nFontes internas:\n".$context);
                if ($reply) {
                    $answer = $reply."\n\nFontes consultadas abaixo.";
                }
            }
            $protocol = null;
        }

        $turn = AssistantTurn::create([
            'user_id' => $user->id, 'conversation_id' => $conversation, 'question' => $question,
            'answer' => $answer, 'results' => $items,
            'pending_action' => $pending, 'tool' => $tool, 'ticket_id' => $protocol,
            'outcome' => $pending ? 'pending' : 'read',
        ]);
        Operations::audit($user, 'assistant.'.($tool ?? 'read'), $protocol, ['turn' => $turn->id, 'outcome' => $turn->outcome, 'results' => count($items),
            'article_ids' => array_values(array_filter(array_column($items, 'id')))]);
        return redirect()->to(route('assistant.index', ['conversation' => $conversation]).'#turno-'.$turn->id);
    }

    public function confirm(Request $request, AssistantTurn $turn, TicketController $tickets, TicketOpening $opening, AssistantTools $tools)
    {
        abort_unless($turn->user_id === $request->user()->id, 404);
        $choice = $request->validate(['choice' => 'required|in:confirm,cancel'])['choice'];
        $path = null;
        DB::transaction(function () use ($request, $turn, $tickets, $opening, $tools, $choice, &$path) {
            $locked = AssistantTurn::query()->lockForUpdate()->findOrFail($turn->id);
            abort_unless($locked->outcome === 'pending' && $locked->created_at->gt(now()->subHour()), 409, 'O rascunho já foi tratado ou expirou.');
            $pending = $locked->pending_action;
            $path = $pending['photo'] ?? null;
            if ($choice === 'confirm') {
                if ($pending['action'] === 'open') {
                    $request->merge($request->validate(['title' => 'required|string|max:150', 'description' => 'required|string|max:2000']));
                    $photo = $path && Storage::disk('local')->exists($path)
                        ? new UploadedFile(Storage::disk('local')->path($path), basename($path), null, null, true) : null;
                    $response = $tickets->store($request, $opening, $photo);
                } else {
                    $ticket = $tools->ticket($request->user(), $locked->ticket_id);
                    $request->merge(['action' => $pending['action']]);
                    $request->headers->set('Accept', 'application/json');
                    $response = $tickets->update($request, $ticket);
                }
                $locked->ticket_id = $response->getData()->id;
            }
            $locked->outcome = $choice === 'confirm' ? 'executed' : 'cancelled';
            $locked->pending_action = null;
            $locked->save();
            Operations::audit($request->user(), 'assistant.'.$locked->outcome, $locked->ticket_id, ['tool' => $locked->tool, 'turn' => $locked->id]);
        });
        if ($path) {
            Storage::disk('local')->delete($path);
        }
        return redirect()->route('assistant.index', ['conversation' => $turn->conversation_id])->with('success',
            $choice === 'confirm' ? 'Ação confirmada. Consulte o protocolo no histórico.' : 'Rascunho cancelado.');
    }

    public function rate(Request $request, AssistantTurn $turn)
    {
        abort_unless($turn->user_id === $request->user()->id, 404);
        $turn->update($request->validate(['rating' => 'required|integer|min:1|max:5']));
        return back()->with('success', 'Avaliação registrada.');
    }

    public function dashboard(Request $request, AssistantProvider $provider)
    {
        abort_unless($request->user()->isAdmin() && $request->user()->allows('reports.dashboard'), 403);
        $counts = [
            'Conversas' => AssistantTurn::distinct()->count('conversation_id'),
            'Chamados registrados' => AssistantTurn::where('tool', 'open_ticket')->where('outcome', 'executed')->count(),
            'Consultas de chamados' => AssistantTurn::where('tool', 'get_ticket')->count(),
            'Buscas de procedimentos' => AssistantTurn::where('tool', 'knowledge_search')->count(),
            'Avaliação média' => round((float) AssistantTurn::avg('rating'), 1),
        ];
        $popular = [];
        foreach (DB::table('operations_audit')->where('action', 'assistant.knowledge_search')->latest('id')->limit(2000)->pluck('changes') as $entry) {
            foreach (json_decode($entry, true)['article_ids'] ?? [] as $article) {
                $popular[$article] = ($popular[$article] ?? 0) + 1;
            }
        }
        arsort($popular);
        $popular = array_slice($popular, 0, 5, true);
        $popularTitles = \App\Models\KnowledgeArticle::whereIn('id', array_keys($popular))->pluck('title', 'id');
        $counts['Tempo estimado economizado (minutos)'] = $counts['Chamados registrados'] * 3 + $counts['Consultas de chamados'];
        return view('assistant-dashboard', ['settings' => $provider->settings(), 'counts' => $counts, 'lastTest' => session('provider_test'), 'popular' => $popular, 'popularTitles' => $popularTitles]);
    }

    public function settings(Request $request)
    {
        abort_unless($request->user()->isAdmin(), 403);
        $data = $request->validate([
            'provider' => ['required', Rule::in(array_keys(AssistantProvider::PROVIDERS))],
            'model' => 'nullable|required_unless:provider,manual|string|max:100|regex:/\A[a-zA-Z0-9_.:\/-]+\z/',
            'secret' => 'nullable|string|max:500',
        ]);
        $setting = AssistantSetting::find(1);
        $secret = $data['secret'] ?? ($setting?->provider === $data['provider'] ? $setting->secret : null);
        if (in_array($data['provider'], ['openai', 'anthropic', 'gemini'], true) && !$secret) {
            return back()->withErrors(['provider' => 'Informe a chave do provedor selecionado.']);
        }
        $setting ??= new AssistantSetting();
        $setting->id = 1;
        $setting->fill(['provider' => $data['provider'], 'model' => $data['model'] ?? '',
            'secret' => in_array($data['provider'], ['openai', 'anthropic', 'gemini'], true) ? $secret : null])->save();
        Operations::audit($request->user(), 'assistant.settings', 1, ['provider' => $setting->provider, 'model' => $setting->model]);
        return back()->with('success', 'Provedor atualizado.');
    }

    public function test(Request $request, AssistantProvider $provider)
    {
        abort_unless($request->user()->isAdmin(), 403);
        return back()->with('provider_test', $provider->answer('Responda somente com a palavra OK.') !== null
            ? 'O provedor respondeu ao teste.' : 'O provedor não respondeu ao teste.');
    }
}
