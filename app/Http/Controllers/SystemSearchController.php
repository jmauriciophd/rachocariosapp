<?php

namespace App\Http\Controllers;

use App\Models\KnowledgeArticle;
use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

final class SystemSearchController
{
    public function __invoke(Request $request)
    {
        $user = $request->user();
        abort_unless($user->allows('reports.dashboard'), 403);

        $term = trim($request->validate(['q' => 'nullable|string|max:100'])['q'] ?? '');
        $normalize = static fn (string $text) => Str::lower(Str::ascii($text));
        $needle = $normalize($term);
        $canCreate = $user->allows('tickets.create') && $user->role !== 'tecnico';
        $localAi = app(\App\Services\LocalAiAccess::class)->enabled();
        if ($canCreate && preg_match('/^(?:abra|abrir|crie|criar|registre|registrar)\s+(?:(?:um|novo)\s+)*chamado(?:\s+(com ia|manual(?:mente)?))?[.!?]*$/', $needle, $open)) {
            if (($open[1] ?? '') === 'com ia' && $localAi) {
                return redirect()->to(route('assistant.index', ['foco' => 'mensagem']).'#assistant-message');
            }
            return redirect()->route('tickets.intake');
        }
        $modules = collect([
            ['Chamados', 'protocolo solicitações manutenção fila cadastro', 'tickets.index', [], true],
            ['Meus chamados', 'atribuídos técnico manutenção', 'tickets.mine', [], true],
            ['Novo chamado', 'registrar abrir manutenção', 'tickets.create', [], $canCreate],
            ['Relatório de manutenção', 'relatórios indicadores tempo funcionário pdf', 'tickets.report', [], $user->allows('reports.read')],
            ['Relatório de atrasados', 'prazo vencidos sla manutenção', 'tickets.report', ['quick' => 'atrasados'], $user->allows('reports.read')],
            ['Base de conhecimento', 'procedimentos documentos manuais faq normas tutoriais', 'knowledge.index', [], true],
            ['Atendente IA', 'assistente inteligência artificial chat ollama', 'assistant.index', [], $localAi],
            ['Cadastros', 'funcionários colaboradores responsáveis setores locais suítes categorias', 'registries.index', [], $user->canAccessRegistry()],
            ['Backup e restauração', 'copia segurança recuperar banco rotina', 'backups.index', [], $user->allows('backup.manage')],
            ['Permissões', 'perfis acesso papéis usuários', 'operations.permissions', [], $user->isAdmin() && $user->allows('users.roles')],
            ['Regras operacionais', 'categorias status sla', 'operations.rules', [], $user->allows('settings.categories') || $user->allows('settings.status') || $user->allows('settings.sla')],
            ['Notificações', 'avisos alertas', 'operations.notices', [], true],
            ['Chamados Off-line', 'cadastro sincronização aplicativo sem conexão', 'mobile.create', [], true],
        ])->filter(fn ($entry) => $entry[4] && ($needle === '' || str_contains($normalize($entry[0].' '.$entry[1]), $needle)));

        $tickets = $articles = collect();
        if ($term !== '') {
            $tickets = Ticket::visibleTo($user)
                ->where(function ($query) use ($term) {
                    if (preg_match('/^(?:(?:chamado|protocolo)\s+)?#?\s*([0-9]{1,16})$/iu', $term, $match)) {
                        $query->where('id', (int) $match[1]);
                        return;
                    }
                    foreach (['title', 'location', 'description'] as $field) {
                        $query->orWhere($field, 'like', '%'.$term.'%');
                    }
                })->latest('id')->limit(8)->get(['id', 'title', 'status']);
            $articles = KnowledgeArticle::query()
                ->when(!$user->allows('knowledge.manage'), fn ($query) => $query->where('published', true))
                ->where(fn ($query) => $query->where('title', 'like', '%'.$term.'%')->orWhere('body', 'like', '%'.$term.'%'))
                ->latest('id')->limit(6)->get(['id', 'title', 'kind']);
        }

        return view('system-search', compact('term', 'modules', 'tickets', 'articles'));
    }
}
