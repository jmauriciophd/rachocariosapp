<?php

namespace App\Http\Controllers;

use App\Models\AssistantTurn;
use App\Models\Ticket;
use App\Services\AssistantTools;
use App\Services\Operations;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;

final class AssistantMcpController
{
    public function __invoke(Request $request, AssistantTools $tools)
    {
        $input = $request->json()->all();
        $id = $input['id'] ?? null;
        $method = $input['method'] ?? null;
        $params = $input['params'] ?? [];
        if (($input['jsonrpc'] ?? '') !== '2.0' || !is_string($method) || !is_array($params) ||
            ($id !== null && !is_scalar($id))) {
            return $this->reply(null, ['error' => ['code' => -32600, 'message' => 'Invalid Request']]);
        }

        if ($method === 'notifications/initialized') {
            return response()->noContent(202);
        }
        if ($method === 'initialize') {
            return $this->reply($id, ['result' => [
                'protocolVersion' => '2025-11-25', 'capabilities' => ['tools' => (object) []],
                'serverInfo' => ['name' => 'rancho', 'version' => '1.0.0'],
            ]]);
        }
        if ($method === 'ping') {
            return $this->reply($id, ['result' => (object) []]);
        }
        if ($method === 'tools/list') {
            $catalog = [];
            foreach (AssistantTools::TOOLS as $name => [$description, $properties, $required]) {
                $catalog[] = [
                    'name' => $name, 'description' => $description,
                    'inputSchema' => ['type' => 'object', 'properties' => (object) array_map(fn ($type) => ['type' => $type], $properties),
                        'required' => $required, 'additionalProperties' => false],
                ];
            }
            return $this->reply($id, ['result' => ['tools' => $catalog]]);
        }
        if ($method !== 'tools/call') {
            return $this->reply($id, ['error' => ['code' => -32601, 'message' => 'Method not found']]);
        }

        $name = $params['name'] ?? null;
        $arguments = $params['arguments'] ?? [];
        if (!is_string($name) || !isset(AssistantTools::TOOLS[$name]) || !is_array($arguments)) {
            return $this->reply($id, ['error' => ['code' => -32602, 'message' => 'Invalid params']]);
        }
        $validator = Validator::make($arguments, match ($name) {
            'open_ticket' => ['title' => 'required|string|max:150', 'description' => 'required|string|max:2000'],
            'get_ticket' => ['protocol' => 'required|integer|min:1'],
            'update_ticket' => ['protocol' => 'required|integer|min:1', 'action' => 'required|in:anotar,aprovar',
                'note' => 'required_if:action,anotar|nullable|string|max:2000'],
            'knowledge_search' => ['query' => 'required|string|max:150'],
            default => [],
        });
        if ($validator->fails()) {
            return $this->reply($id, ['error' => ['code' => -32602, 'message' => 'Parâmetros inválidos']]);
        }

        $user = $request->user();
        $args = $validator->validated();
        $ticket = isset($args['protocol']) ? Ticket::visibleTo($user)->with('assignee')->find($args['protocol']) : null;
        $result = match ($name) {
            'get_ticket' => $ticket ? $tools->summary($ticket) : null,
            'get_user' => $user->only(['id', 'name', 'role', 'sector_id']),
            'get_categories' => Ticket::categories(),
            'knowledge_search' => $tools->search($args['query'])->all(),
            'open_ticket' => $user->allows('tickets.create')
                ? $this->propose($request, $name, ['action' => 'open'] + $args) : null,
            'update_ticket' => $ticket && !$ticket->triage_required && $this->allowsUpdate($request, $ticket, $args['action'])
                ? $this->propose($request, $name, $args, $ticket) : null,
        };
        Operations::audit($user, 'mcp.'.$name, $ticket?->id, ['allowed' => $result !== null]);
        $text = $result === null ? 'Ação indisponível para este perfil ou protocolo.' :
            json_encode($result, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        return $this->reply($id, ['result' => ['content' => [['type' => 'text', 'text' => $text]], 'isError' => $result === null]]);
    }

    private function allowsUpdate(Request $request, Ticket $ticket, string $action): bool
    {
        $user = $request->user();
        if ($action === 'aprovar') {
            return $ticket->status === 'resolvida' && $user->managesSector($ticket) && $user->allows('tickets.close');
        }
        return in_array($ticket->status, ['aguardando', 'andamento'], true)
            && $ticket->assignee_id === $user->id && $user->allows('tickets.edit');
    }

    private function propose(Request $request, string $tool, array $details, ?Ticket $ticket = null): array
    {
        $turn = AssistantTurn::create([
            'user_id' => $request->user()->id, 'conversation_id' => (string) Str::uuid(),
            'question' => 'Ação solicitada pela integração MCP',
            'answer' => 'Revise os dados e confirme a ação no Rancho.',
            'tool' => $tool, 'pending_action' => $details, 'outcome' => 'pending', 'ticket_id' => $ticket?->id,
        ]);
        return ['confirmation_required' => true, 'url' => route('assistant.index', ['conversation' => $turn->conversation_id])];
    }

    private function reply($id, array $payload)
    {
        return response()->json(['jsonrpc' => '2.0', 'id' => $id] + $payload);
    }
}
