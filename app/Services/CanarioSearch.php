<?php

namespace App\Services;

use App\Models\HotelLocation;
use App\Models\KnowledgeArticle;
use App\Models\RequestType;
use App\Models\Sector;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class CanarioSearch
{
    public const AREAS = [
        'geral' => 'Visão geral', 'chamados' => 'Chamados', 'relatorios' => 'Relatórios',
        'conhecimento' => 'Base de conhecimento', 'cadastros' => 'Cadastros', 'backup' => 'Backup',
    ];
    private const LABELS = [
        'chamados' => 'Chamados', 'relatorios' => 'Relatórios', 'conhecimento' => 'Procedimentos e documentos',
        'funcionarios' => 'Funcionários', 'locais' => 'Locais e suítes', 'setores' => 'Setores',
        'tipos' => 'Tipos de solicitação', 'auditoria' => 'Auditoria', 'backup' => 'Backup',
    ];
    private const AUDIT = [
        'ticket.prioridade' => 'Prioridade de chamado alterada', 'ticket.importance' => 'Importância de chamado alterada',
        'ticket.atribuir' => 'Responsável de chamado alterado', 'ticket.prazo' => 'Prazo de chamado alterado',
        'user.created' => 'Funcionário cadastrado', 'user.edited' => 'Cadastro atualizado',
        'user.sector' => 'Setor de funcionário atualizado', 'user.active' => 'Situação de conta alterada',
        'profile.created' => 'Perfil cadastrado', 'profile.updated' => 'Perfil atualizado',
        'knowledge.save' => 'Base de conhecimento atualizada',
    ];

    public function search(User $user, string $message, string $context): array
    {
        // Bound LIKE parameters; wildcard characters entered in the UI are separators, not operators.
        $message = trim(preg_replace('/\s+/u', ' ', $message), " .?!");
        $plain = Str::lower(Str::ascii($message));
        if (preg_match('/^(?:feche|encerre|exclua|apague|atribua|altere|mude|marque|edite|salve|restaure|abra um|crie um|registre)\b/', $plain)) {
            return ['message' => 'Nesta versão só faço consultas. Nenhum chamado ou cadastro foi alterado.'];
        }
        if (preg_match('/^(?:(?:consultar?|consulte|busque|buscar|pesquisar?|pesquise|ver|mostre|mostrar|listar?|liste)(?: (?:o|a|os|as|no|na|em))? )?(?:estoque|inventario|reservas?|check[- ]?(?:in|out)|ocupacao)(?:\b|$)/', $plain)) {
            return ['message' => 'Esta versão do Rancho não tem consulta a estoque nem a reservas ou ocupação de hospedagem. Posso pesquisar o cadastro de locais e os chamados que você tem permissão para ver.'];
        }

        // Keep spelling and accents for database searches, normalizing only the intent.
        $message = preg_replace('/^(?:consulte|consultar|busque|buscar|pesquise|pesquisar|mostre|mostrar|liste|listar|ver)(?:\s+(?:os?|as?|no|na|em))?\s+/iu', '', $message);
        $area = [
            'funcionarios' => 'funcion[aá]rios?|colaborador(?:es)?|equipe',
            'conhecimento' => 'procedimentos?|documentos?|manua(?:is|l)|base de conhecimento',
            'locais' => 'loca(?:is|l)|hospedagem',
            'setores' => 'setor(?:es)?',
            'tipos' => 'tipos? de solicita[cç][aã]o|categorias?',
            'auditoria' => 'auditorias?|hist[oó]rico do chamado',
            'chamados' => 'chamados?',
            'relatorios' => 'relat[oó]rios?',
            'backup' => 'backups?',
        ];
        $preferred = null;
        foreach ($area as $group => $pattern) {
            if (preg_match('/^(?:'.$pattern.')(?:\s*:\s*|\s+|$)(.*)$/iu', $message, $m)) {
                $preferred = $group;
                $term = trim(preg_replace('/^(?:de|do|da|dos|das)\s+/iu', '', $m[1]));
                break;
            }
        }
        if ($preferred === 'auditoria') {
            // Preserve the protocol when entered as “Histórico do chamado 123”.
            return $this->audit($user, $term);
        }
        if ($preferred === 'backup' || ($context === 'backup' && $preferred === null && preg_match('/\A[a-z0-9][a-z0-9_-]{0,47}\z/i', $message))) {
            abort_unless($user->allows('backup.manage'), 403);
            $folder = $preferred === 'backup' ? $term : $message;
            if ($folder !== '' && (!preg_match('/\A[a-z0-9][a-z0-9_-]{0,47}\z/i', $folder) ||
                preg_match('/\A(?:con|prn|aux|nul|com[0-9]|lpt[0-9])\z/i', $folder))) {
                return ['message' => 'Informe o nome de uma subpasta válida ou use a pesquisa padrão do Backup.'];
            }
            return ['message' => 'Consulte as cópias na tela de Backup. Nenhum arquivo foi aberto pelo Canário.',
                'links' => [['title' => 'Abrir consulta de backup', 'url' => route('backups.index', $folder !== '' ? ['pasta' => $folder] : [])]]];
        }

        $term = trim(str_replace(['%', '_', '\\'], ' ', $term ?? $message));
        if ($preferred && !$this->allowed($user, $preferred)) {
            abort(403);
        }
        if (mb_strlen($term) < 2 && !$preferred) {
            return ['message' => 'Digite pelo menos duas letras ou consulte um chamado pelo protocolo.'];
        }

        $order = match ($context) {
            'relatorios' => ['relatorios', 'chamados'],
            'conhecimento' => ['conhecimento'],
            'cadastros' => ['funcionarios', 'locais', 'setores', 'tipos'],
            default => ['chamados'],
        };
        if ($preferred) array_unshift($order, $preferred);
        $order = array_unique([...$order, 'chamados', 'conhecimento', 'funcionarios', 'locais', 'setores', 'tipos', 'relatorios']);
        $groups = [];
        foreach ($order as $name) {
            if (!$this->allowed($user, $name) || ($term === '' && $name !== $preferred)) continue;
            $items = $this->items($user, $name, mb_substr($term, 0, 100), $name === $preferred || ($context === 'relatorios' && $name === 'relatorios'));
            if ($items !== []) $groups[] = ['label' => self::LABELS[$name], 'items' => $items];
        }
        return [
            'message' => $groups === [] ? 'Não encontrei resultados nas áreas que você pode consultar.' : 'Resultados nas áreas autorizadas:',
            'groups' => $groups,
        ];
    }

    private function allowed(User $user, string $group): bool
    {
        return match ($group) {
            'funcionarios' => $user->isAdmin() || ($user->sector_id !== null &&
                ($user->allows('users.create') || $user->allows('users.edit') || $user->allows('users.disable'))),
            'locais' => $user->isAdmin(),
            'setores' => $user->isAdmin() || $user->allows('settings.notifications'),
            'tipos' => $user->isAdmin() || $user->allows('settings.categories'),
            'relatorios' => $user->allows('reports.read'),
            'backup' => $user->allows('backup.manage'),
            default => true,
        };
    }

    private function items(User $user, string $name, string $term, bool $preferred): array
    {
        $pattern = '%'.$term.'%';
        return match ($name) {
            'chamados' => Ticket::visibleTo($user)
                ->when($user->role === 'tecnico', fn (Builder $q) => $q->where('assignee_id', $user->id))
                ->when($term !== '', fn (Builder $q) => $q->where(fn (Builder $s) => $s
                    ->whereLike('title', $pattern)->orWhereLike('location', $pattern)->orWhereLike('description', $pattern)))
                ->operationalOrder()->limit(4)->get(['id','title','status'])
                ->map(fn (Ticket $row) => ['title' => '#'.$row->id.' · '.$row->title, 'url' => route('tickets.show', $row)])->all(),
            'conhecimento' => KnowledgeArticle::query()
                ->when(!$user->allows('knowledge.manage'), fn (Builder $q) => $q->where('published', true))
                ->when($term !== '', fn (Builder $q) => $q->where(fn (Builder $s) => $s
                    ->whereLike('title', $pattern)->orWhereLike('body', $pattern)))
                ->latest('id')->limit(4)->get(['title','kind','published'])
                ->map(fn (KnowledgeArticle $a) => [
                    'title' => $a->title.($a->published ? '' : ' · Rascunho'),
                    'url' => route('knowledge.index', ['q' => Str::limit($a->title, 150, ''), 'kind' => $a->kind]),
                ])->all(),
            'funcionarios' => User::query()->employees()
                ->when(!$user->isAdmin(), fn (Builder $q) => $q->where('sector_id', $user->sector_id))
                ->when($term !== '', fn (Builder $q) => $q->where(fn (Builder $s) => $s->whereLike('name', $pattern)->orWhereLike('nickname', $pattern)))
                ->orderBy('name')->limit(4)->get(['name'])
                ->map(fn (User $row) => ['title' => $row->name,
                    'url' => $user->isAdmin() ? route('registries.index', ['secao' => 'funcionarios', 'buscar_funcionario' => Str::limit($row->name, 100, '')]) : null,
                ])->all(),
            'locais' => HotelLocation::query()->when($term !== '', fn (Builder $q) => $q->whereLike('name', $pattern))
                ->orderBy('name')->limit(4)->get(['name','type'])
                ->map(fn (HotelLocation $row) => ['title' => $row->name.' · '.(HotelLocation::TYPES[$row->type][0] ?? 'Local'),
                    'url' => route('registries.index', ['secao' => 'locais'])])->all(),
            'setores' => Sector::query()->when($term !== '', fn (Builder $q) => $q->whereLike('name', $pattern))
                ->orderBy('name')->limit(4)->get(['name'])
                ->map(fn (Sector $row) => ['title' => $row->name, 'url' => route('registries.index', ['secao' => 'setores'])])->all(),
            'tipos' => RequestType::query()->when($term !== '', fn (Builder $q) => $q->whereLike('name', $pattern))
                ->orderBy('name')->limit(4)->get(['name'])
                ->map(fn (RequestType $row) => ['title' => $row->name, 'url' => route('registries.index', ['secao' => 'tipos'])])->all(),
            'relatorios' => $preferred ? [['title' => $term === '' ? 'Abrir relatório do Rancho' : 'Abrir relatório para “'.$term.'”',
                'url' => route('tickets.report', $term === '' ? [] : ['q' => $term])]] : [],
            default => [],
        };
    }

    private function audit(User $user, string $term): array
    {
        if (preg_match('/^(?:chamado\s+)?#?([0-9]{1,12})$/i', $term, $match)) {
            abort_unless($user->allows('reports.read'), 403);
            $ticket = Ticket::visibleTo($user)->whereKey((int) $match[1])->first(['id','sector_id']);
            if (!$ticket || !$user->managesSector($ticket)) {
                return ['message' => 'Não encontrei histórico de chamado autorizado para esta consulta.'];
            }
            $items = $ticket->events()->limit(8)->get(['action', 'created_at'])
                ->map(fn ($row) => ['title' => $row->created_at->format('d/m/Y H:i').' · '.$row->action,
                    'url' => route('tickets.show', $ticket)])->all();
            return ['message' => $items ? 'Eventos recentes do chamado #'.$ticket->id.':' : 'Nenhum evento encontrado.',
                'groups' => $items ? [['label' => 'Histórico do chamado', 'items' => $items]] : []];
        }
        // There was no page to browse system-wide audits. Expose a deliberately restricted summary only.
        abort_unless($user->isMasterAccount() && $user->isAdmin(), 403);
        if ($term !== '' && !in_array(Str::lower(Str::ascii($term)), ['recentes', 'recente', 'ultimos 30 dias'], true)) {
            return ['message' => 'Peça “Auditoria recente” ou “Auditoria do chamado 152”.'];
        }
        $items = DB::table('operations_audit')->where('created_at', '>=', now()->subDays(30))
            ->whereIn('action', array_keys(self::AUDIT))->latest('id')->limit(10)->get(['action','created_at'])
            ->map(fn ($row) => ['title' => Carbon::parse($row->created_at)->format('d/m/Y H:i').' · '.self::AUDIT[$row->action]])->all();
        return ['message' => $items ? 'Resumo de eventos operacionais dos últimos 30 dias:' : 'Sem eventos no recorte permitido.',
            'groups' => $items ? [['label' => 'Auditoria resumida', 'items' => $items]] : []];
    }
}
