<?php

namespace App\Services;

use App\Models\KnowledgeArticle;
use App\Models\Ticket;
use App\Models\User;

final class AssistantTools
{
    public const TOOLS = [
        'open_ticket' => ['Preparar solicitação para triagem', ['title' => 'string', 'description' => 'string'], ['title', 'description']],
        'get_ticket' => ['Consultar protocolo visível ao usuário', ['protocol' => 'integer'], ['protocol']],
        'update_ticket' => ['Preparar andamento ou fechamento para confirmação', ['protocol' => 'integer', 'action' => 'string', 'note' => 'string'], ['protocol', 'action']],
        'get_user' => ['Consultar o usuário autenticado', [], []],
        'get_categories' => ['Consultar as categorias existentes', [], []],
        'knowledge_search' => ['Buscar procedimentos publicados', ['query' => 'string'], ['query']],
    ];

    public function ticket(User $user, int $protocol): Ticket
    {
        return Ticket::visibleTo($user)->with('assignee')->findOrFail($protocol);
    }

    public function summary(Ticket $ticket): array
    {
        return [
            'protocol' => $ticket->id, 'title' => $ticket->title,
            'status' => $ticket->triage_required ? 'Aguardando triagem' : Ticket::statuses()[$ticket->status],
            'assignee' => $ticket->assignee?->name,
            'priority' => Ticket::PRIORITIES[$ticket->priority],
            'deadline' => $ticket->due_at?->format('d/m/Y H:i'),
            'opened' => $ticket->created_at->format('d/m/Y H:i'),
            'updated' => $ticket->updated_at->format('d/m/Y H:i'),
            'url' => route('tickets.show', $ticket),
        ];
    }

    public function mine(User $user)
    {
        return Ticket::visibleTo($user)->where('assignee_id', $user->id)->where('status', '!=', 'concluida')
            ->with('assignee')->latest()->limit(12)->get()->map($this->summary(...));
    }

    public function search(string $query)
    {
        $terms = $this->terms($query);
        if (!$terms) {
            return collect();
        }
        return KnowledgeArticle::query()->where('published', true)
            ->where(function ($root) use ($terms) {
                foreach ($terms as $term) {
                    $root->orWhere('title', 'like', '%'.$term.'%')->orWhere('body', 'like', '%'.$term.'%');
                }
            })
            ->orderByRaw('CASE WHEN title LIKE ? THEN 0 ELSE 1 END', ['%'.$terms[0].'%'])
            ->latest()->limit(5)->get()
            ->map(fn ($row) => [
                'id' => $row->id, 'title' => $row->title, 'kind' => $row->kind,
                'excerpt' => $this->excerpt($row->body, $terms),
                'url' => route('knowledge.index', ['q' => $row->title]),
            ]);
    }

    public function searchTickets(User $user, string $query)
    {
        $terms = $this->terms($query);
        if (!$terms) {
            return collect();
        }
        return Ticket::visibleTo($user)->with('assignee')->where(function ($root) use ($terms) {
            foreach ($terms as $term) {
                $root->orWhere('title', 'like', '%'.$term.'%')->orWhere('location', 'like', '%'.$term.'%');
            }
        })->latest()->limit(5)->get()->map($this->summary(...));
    }

    private function terms(string $query): array
    {
        preg_match_all('/[\p{L}\p{N}]{3,40}/u', mb_strtolower($query), $matches);
        return array_slice(array_values(array_diff(array_unique($matches[0]), [
            'como', 'quero', 'para', 'qual', 'onde', 'sobre', 'favor', 'buscar', 'pesquisar',
            'consulte', 'consultar', 'mostre', 'chamado', 'chamados', 'procedimento', 'documentação',
        ])), 0, 5);
    }

    private function excerpt(string $body, array $terms): string
    {
        foreach ($terms as $term) {
            $index = mb_stripos($body, $term);
            if ($index !== false) {
                return mb_substr($body, max(0, $index - 100), 1000);
            }
        }
        return mb_substr($body, 0, 1000);
    }
}
