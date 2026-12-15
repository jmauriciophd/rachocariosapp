<?php

namespace App\Http\Controllers;

use App\Models\HotelLocation;
use App\Models\Ticket;
use App\Models\RequestType;
use App\Models\Sector;
use App\Models\User;
use App\Services\TicketOpening;
use App\Services\TicketPriority;
use App\Services\OfflineDevice;
use App\Services\Operations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TicketController
{
    private const PDF_TICKET_LIMIT = 300;
    private const PHOTO_MESSAGES = [
        'photos.max' => 'Selecione até cinco fotos.',
        'photos.*.image' => 'Anexe apenas imagens JPEG, PNG ou WebP.',
        'photos.*.mimes' => 'Anexe apenas imagens JPEG, PNG ou WebP.',
        'photos.*.max' => 'Cada foto pode ter até 5 MB.',
        'photos.*.dimensions' => 'A foto pode ter até 10.000 pixels de largura e de altura.',
    ];

    private function validatedFilters(Request $request): array
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:100',
            'quick' => 'nullable|in:meus,livres,atrasados,atencao,hoje,hospedes',
            'sector_id' => 'nullable|integer|exists:sectors,id',
            'assignee_id' => 'nullable|integer|exists:users,id',
            'status' => ['nullable', Rule::in(array_keys(Ticket::statuses()))],
            'priority' => ['nullable', Rule::in(array_keys(Ticket::PRIORITIES))],
            'area' => ['nullable', Rule::in(array_keys(Ticket::AREAS))],
            'occupancy' => ['nullable', Rule::in(array_keys(Ticket::OCCUPANCY))],
            'location' => 'nullable|string|max:100',
            'important' => 'nullable|boolean',
            'from' => 'nullable|date_format:Y-m-d',
            'closed_from' => 'nullable|date_format:Y-m-d',
            'closed_to' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('closed_from'), 'after_or_equal:closed_from')],
            'to' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('from'), 'after_or_equal:from')],
        ]);

        return array_filter($filters, static fn ($value) => $value !== null && $value !== '');
    }

    private function filtered(Request $request, ?array $filters = null): Builder
    {
        $filters ??= $this->validatedFilters($request);
        $query = Ticket::visibleTo($request->user());
        foreach (['status', 'priority', 'area', 'occupancy', 'location', 'sector_id', 'assignee_id'] as $field) {
            if (isset($filters[$field])) {
                $query->where($field, $filters[$field]);
            }
        }
        if (isset($filters['important'])) {
            $query->markedImportant((bool) $filters['important']);
        }
        if (isset($filters['from'])) {
            $query->where('created_at', '>=', \Illuminate\Support\Carbon::parse($filters['from'])->startOfDay());
        }
        if (isset($filters['to'])) {
            $query->where('created_at', '<', \Illuminate\Support\Carbon::parse($filters['to'])->addDay()->startOfDay());
        }
        if (isset($filters['closed_from']) || isset($filters['closed_to'])) {
            $query->where('status', 'concluida');
            if (isset($filters['closed_from'])) {
                $query->where('completed_at', '>=', \Illuminate\Support\Carbon::parse($filters['closed_from'])->startOfDay());
            }
            if (isset($filters['closed_to'])) {
                $query->where('completed_at', '<', \Illuminate\Support\Carbon::parse($filters['closed_to'])->addDay()->startOfDay());
            }
        }
        if (isset($filters['q'])) {
            $term = $filters['q'];
            $query->where(function (Builder $nested) use ($term) {
                if (preg_match('/^(?:(?:chamado|protocolo)\s+)?#?\s*([0-9]{1,16})$/iu', $term, $matches)) {
                    $nested->where('id', (int) $matches[1]);
                    return;
                }
                foreach (['title', 'location', 'description'] as $column) {
                    $nested->orWhere($column, 'like', '%'.$term.'%');
                }
            });
        }
        match ($filters['quick'] ?? null) {
            'meus' => $query->where('assignee_id', $request->user()->id),
            'livres' => $query->whereNull('assignee_id')->where('status', 'aguardando'),
            'atrasados' => $query->where('due_at', '<', now())->where('status', '!=', 'concluida'),
            'atencao' => $query->requiringAttention(),
            'hoje' => $query->whereDate('created_at', today()),
            'hospedes' => $query->where('origin', 'hospede'),
            default => null,
        };
        return $query;
    }

    public function index(Request $request)
    {
        $user = $request->user();
        if ($request->routeIs('tickets.all')) {
            abort_unless($user->allows('tickets.all'), 403);
        }
        if ($request->routeIs('tickets.mine') || ($request->routeIs('tickets.index') && $user->role === 'tecnico')) {
            $request->merge(['quick' => in_array($request->input('quick'), ['atrasados', 'atencao'], true) ? $request->input('quick') : 'meus']);
        }
        $query = $this->filtered($request);
        $mine = $request->routeIs('tickets.mine') || ($request->routeIs('tickets.index') && $user->role === 'tecnico');
        if ($mine) {
            $query->where('assignee_id', $user->id);
        }
        if (!$request->anyFilled(['status', 'q', 'closed_from', 'closed_to']) && !$request->boolean('all')) {
            $query->where('status', '!=', 'concluida');
        }
        $tickets = $query->with(['assignee:id,name', 'sector:id,name'])
            ->operationalOrder()->select([
                'id', 'origin', 'created_at', 'title', 'location', 'occupancy', 'sector_id',
                'priority', 'status', 'due_at', 'important', 'triage_required', 'assignee_id',
            ])->withOpeningIndicators()->paginate(20)->withQueryString();
        $visible = Ticket::visibleTo($user)->when($mine, fn ($q) => $q->where('assignee_id', $user->id))->where('status', '!=', 'concluida');
        $attentionCount = (clone $visible)->requiringAttention()->count();
        $counts = $visible->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');

        return view('index', compact('tickets', 'counts', 'mine', 'attentionCount')
            + ['statusLabels' => Ticket::statuses()] + $this->filterOptions());
    }

    private function filterOptions(): array
    {
        return [
            'sectors' => Sector::query()->orderBy('name')->pluck('name', 'id')->all(),
            'employees' => User::query()->employees()->orderBy('name')->pluck('name', 'id')->all(),
        ];
    }

    public function report(Request $request)
    {
        $user = $request->user();
        $isPdf = $request->routeIs('tickets.pdf');
        abort_unless($user->allows($isPdf ? 'reports.export' : 'reports.read'), 403);
        $filters = $this->validatedFilters($request);
        [$query, $periodStart, $periodEnd] = $this->reportSelection($request, $filters);
        $canExportCsv = $user->allows('reports.export') && $user->allows('tickets.all');
        $tickets = (clone $query)->orderByDesc('id');
        if ($isPdf) {
            $reportTickets = (clone $tickets)->limit(self::PDF_TICKET_LIMIT + 1)
                ->get(['id', 'title', 'status', 'created_at']);
            if ($reportTickets->count() > self::PDF_TICKET_LIMIT) {
                return response()->view('report-pdf-limit', [
                    'limit' => self::PDF_TICKET_LIMIT,
                    'reportUrl' => $user->allows('reports.read') ? route('tickets.report', $filters) : null,
                    'canExportCsv' => $canExportCsv && $user->allows('reports.read'),
                ], 422);
            }
        }
        [$counts, $overdue] = $this->reportCounts($query);
        $hours = DB::table('ticket_events')
            ->join('users', 'users.id', '=', 'ticket_events.user_id')
            ->whereIn('ticket_id', (clone $query)->select('tickets.id'))
            ->whereIn('ticket_events.user_id', User::query()->employees()->select('id'))
            ->where('minutes', '>', 0)
            ->selectRaw('users.name, SUM(minutes) AS total')
            ->groupBy('users.id', 'users.name')->orderBy('users.name')->get();
        if ($isPdf) {
            $pdf = new \Dompdf\Dompdf(['isRemoteEnabled' => false, 'defaultFont' => 'DejaVu Sans']);
            $pdf->loadHtml(view('report-pdf', compact('counts', 'overdue', 'hours', 'reportTickets', 'periodStart', 'periodEnd'))->render(), 'UTF-8');
            $pdf->setPaper('A4');
            $pdf->render();
            return response($pdf->output(), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="relatorio-manutencao.pdf"',
            ]);
        }
        $reportTickets = $tickets->simplePaginate(8, ['id', 'title', 'status'], 'chamados')->appends($filters);

        return view('report', compact('counts', 'overdue', 'hours', 'reportTickets', 'filters', 'periodStart', 'periodEnd', 'canExportCsv') + $this->filterOptions());
    }

    public function canario(Request $request, \App\Services\CanarioSearch $search)
    {
        abort_unless(config('hotel.canario_pilot'), 404);
        $actor = $request->user();
        abort_unless($actor->active, 403);
        $data = $request->validate([
            'message' => 'required|string|max:180',
            'context' => ['nullable', Rule::in(array_keys(\App\Services\CanarioSearch::AREAS))],
        ]);
        $message = $data['message'];
        $text = trim(preg_replace('/\s+/', ' ', \Illuminate\Support\Str::lower(\Illuminate\Support\Str::ascii($message))), " .?!");

        $query = Ticket::visibleTo($actor)->when($actor->role === 'tecnico', fn (Builder $items) =>
            $items->where('assignee_id', $actor->id));
        $labels = Ticket::statuses();

        if (preg_match('/^(?:(?:como esta(?: o)?|consultar?|consulte(?: o)?|mostrar?|mostre(?: o)?|ver(?: o)?|qual o status do) )?(?:chamado |protocolo )?#?([0-9]{1,12})$/', $text, $match)) {
            $ticket = $query->whereKey((int) $match[1])->first(['id', 'title', 'status']);
            return response()->json($ticket ? [
                'message' => 'Situação do chamado:',
                'tickets' => [$this->canarioTicket($ticket, $labels)],
            ] : ['message' => 'Não encontrei esse chamado entre os que você pode consultar.']);
        }

        if (preg_match('/^(?:(?:mostre|listar?|liste|ver|consultar?|quais|quais sao|quais chamados estao) )?(?:os )?(meus chamados(?: em aberto| abertos| atrasados| atribuidos)?|chamados (?:em aberto|abertos|atrasados|(?:foram )?atribuidos (?:a|para) mim)|atrasados)$/', $text, $match)) {
            $mine = str_contains($match[1], 'meus') || str_contains($match[1], ' mim') || $actor->role === 'tecnico';
            $overdue = str_contains($match[1], 'atrasados');
            $query->whereIn('status', ['aguardando', 'andamento'])
                ->when($mine, fn (Builder $items) => $items->where('assignee_id', $actor->id))
                ->when($overdue, fn (Builder $items) => $items->where('due_at', '<', now()));
            $rows = $query->operationalOrder()->limit(7)->get(['id', 'title', 'status']);
            return response()->json([
                'message' => $rows->isEmpty() ? 'Não há chamados nesse recorte.' :
                    ($rows->count() > 6 ? 'Primeiros 6 chamados da fila:' : 'Chamados encontrados na fila:'),
                'tickets' => $rows->take(6)->map(fn (Ticket $ticket) => $this->canarioTicket($ticket, $labels))->all(),
            ]);
        }

        if (preg_match('/^quantos chamados (?:foram )?abertos (?:n?este|no) mes$/', $text)) {
            $text = 'relatorio deste mes';
        }
        if (preg_match('/^(?:(?:gerar?|gere|mostrar?|mostre|ver|abrir?) (?:o )?)?relatorio(?: detalhado)?(?: (?:de|do|dos|deste|este) (.+))?$/', $text, $match)) {
            abort_unless($actor->allows('reports.read'), 403);
            $period = $match[1] ?? '';
            $end = today();
            $start = $end->copy()->subDays(29);
            $kind = [];
            $label = 'Últimos 30 dias';
            $months = array_flip(explode(' ', '_ janeiro fevereiro marco abril maio junho julho agosto setembro outubro novembro dezembro'));
            if (in_array($period, ['mes', 'mes atual'], true)) {
                $start = $end->copy()->startOfMonth();
                $label = 'Este mês até hoje';
            } elseif (in_array($period, ['chamados criticos', 'criticos', 'chamados atrasados', 'atrasados'], true)) {
                $kind = str_contains($period, 'criticos') ? ['priority' => 'critica'] : ['quick' => 'atrasados'];
            } elseif (!in_array($period, ['', 'manutencao', 'ultimos 30 dias'], true)) {
                if (!preg_match('/^([a-z]+)(?: (?:de )?([0-9]{4}))?$/', $period, $month) || empty($months[$month[1]])) {
                    return response()->json(['message' => 'Informe um mês, este mês, ou peça um relatório de chamados críticos ou atrasados.']);
                }
                $year = isset($month[2]) ? (int) $month[2] : (int) $end->year;
                if ($year < 2000 || $year > (int) $end->year) {
                    return response()->json(['message' => 'Informe um ano entre 2000 e o ano atual.']);
                }
                $start = $end->copy()->setDate($year, $months[$month[1]], 1);
                if ($start->isAfter($end)) {
                    return response()->json(['message' => 'Esse mês ainda não começou. Para um mês anterior, inclua o ano.']);
                }
                $end = $start->copy()->endOfMonth()->min($end);
                $label = 'Período solicitado';
            }
            $filters = $kind + ['from' => $start->toDateString(), 'to' => $end->toDateString()];
            if ($actor->role === 'tecnico') {
                $filters['assignee_id'] = $actor->id;
            }
            [$selection] = $this->reportSelection($request, $filters);
            [$counts, $overdue] = $this->reportCounts($selection);
            return response()->json([
                'message' => $label.': '.$start->format('d/m/Y').' a '.$end->format('d/m/Y').'. Contagem por data de abertura.',
                'report' => [
                    'Total' => $counts->sum(), 'Concluídos' => $counts->get('concluida', 0), 'Atrasados' => $overdue,
                ],
                'url' => route('tickets.report', $filters),
            ]);
        }

        return response()->json($search->search($actor, $message, $data['context'] ?? 'geral'));
    }

    private function canarioTicket(Ticket $ticket, array $labels): array
    {
        return ['id' => $ticket->id, 'title' => $ticket->title,
            'status' => $labels[$ticket->status] ?? $ticket->status, 'url' => route('tickets.show', $ticket)];
    }

    private function reportCounts(Builder $query): array
    {
        $counts = (clone $query)->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');
        $overdue = (clone $query)->where('status', '!=', 'concluida')->where('due_at', '<', now())->count();

        return [$counts, $overdue];
    }

    private function reportSelection(Request $request, array $filters): array
    {
        $query = $this->filtered($request, $filters);
        $periodStart = $periodEnd = null;
        if ($filters === []) {
            $periodEnd = today();
            $periodStart = $periodEnd->copy()->subDays(29);
            $query->where('created_at', '>=', $periodStart)
                ->where('created_at', '<', $periodEnd->copy()->addDay());
        }

        return [$query, $periodStart, $periodEnd];
    }

    public function export(Request $request)
    {
        abort_unless($request->user()->allows('tickets.all') && $request->user()->allows('reports.export'), 403);
        [$query] = $this->reportSelection($request, $this->validatedFilters($request));
        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            $cell = fn (?string $value) => preg_match('/^[\s]*[=+@-]|^[\t\r\n]/', $value ?? '') ? "'".$value : $value;
            fputcsv($out, ['Protocolo', 'Título', 'Status', 'Prioridade', 'Responsável', 'Abertura'], ';', '"', '');
            $labels = Ticket::statuses();
            foreach ($query->select(['id', 'title', 'status', 'priority', 'assignee_id', 'created_at'])
                ->with('assignee:id,name')->lazyById() as $ticket) {
                fputcsv($out, [$ticket->id, $cell($ticket->title), $labels[$ticket->status],
                    Ticket::PRIORITIES[$ticket->priority], $cell($ticket->assignee?->name),
                    $ticket->created_at->format('d/m/Y H:i')], ';', '"', '');
            }
            fclose($out);
        }, 'chamados.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function create(Request $request)
    {
        abort_unless($request->user()->allows('tickets.create'), 403);
        if ($request->user()->role === 'recepcao' || $request->routeIs('tickets.intake') || !app(\App\Services\LocalAiAccess::class)->enabled()) {
            return view('ticket-intake');
        }
        return view('create', [
            'locations' => HotelLocation::query()->orderBy('name')->get(),
            'types' => RequestType::query()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, TicketOpening $opening, ?\Illuminate\Http\UploadedFile $reviewedPhoto = null)
    {
        $user = $request->user();
        abort_unless($user->allows('tickets.create'), 403);
        $simpleOffline = $request->routeIs('api.offline.store') && $request->boolean('offline_intake');
        if ($simpleOffline || $user->role === 'recepcao' || $request->routeIs('assistant.confirm', 'tickets.intake.store')) {
            $canAttachMultiple = ($simpleOffline || $request->routeIs('tickets.intake.store')) && $user->role !== 'recepcao';
            $photoRules = 'nullable|prohibits:photos|image|mimes:jpg,jpeg,png,webp|max:5120';
            if ($simpleOffline) {
                $photoRules .= '|dimensions:max_width=10000,max_height=10000';
            }
            $data = $request->validate([
                'title' => 'required|string|max:150', 'description' => 'required|string|max:2000',
                'submission_key' => 'nullable|uuid',
                'queue_user' => 'required_with:submission_key|nullable|integer|in:'.$user->id,
                'photo' => $user->role === 'recepcao' ? 'prohibited' : $photoRules,
                'offline_photo_count' => $simpleOffline ? 'sometimes|required|integer|min:0|max:5' : 'prohibited',
                'photos' => $canAttachMultiple ? 'nullable|array|list|max:5|prohibits:photo' : 'prohibited',
                'photos.*' => 'required|file|image|mimes:jpg,jpeg,png,webp|max:5120|dimensions:max_width=10000,max_height=10000',
            ], self::PHOTO_MESSAGES);
            if (isset($data['offline_photo_count']) && (int) $data['offline_photo_count'] !== count($data['photos'] ?? [])) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'photos' => 'Nem todas as fotos chegaram ao servidor. Confira os limites de upload e revise o envio.',
                ]);
            }
            $ticket = new Ticket([
                'title' => $data['title'], 'description' => $data['description'], 'area' => 'comum',
                'location' => 'A definir', 'category' => 'outros', 'priority' => 'media', 'occupancy' => 'na',
            ]);
            $ticket->user_id = $user->id;
            $ticket->sector_id = $user->sector_id ?? Sector::query()->orderBy('id')->value('id');
            $ticket->triage_required = true;
            $ticket->submission_key = $data['submission_key'] ?? null;
            $photo = $user->role === 'recepcao' ? null : ($reviewedPhoto ?? $request->file('photo'));
            return $this->created($request, $opening->create(
                $ticket, null, $photo, OfflineDevice::fromSync($request), $data['photos'] ?? []
            ));
        }

        $locationId = $request->validate([
            'hotel_location_id' => 'nullable|integer|exists:hotel_locations,id',
            'submission_key' => 'nullable|uuid',
            'queue_user' => 'required_with:submission_key|nullable|integer|in:'.$request->user()->id,
        ])['hotel_location_id'] ?? null;

        if ($locationId !== null) {
            $location = HotelLocation::query()->findOrFail($locationId);
            $request->merge(['area' => $location->area, 'location' => $location->name]);
        }

        $data = $request->validate([
            'area' => ['required', Rule::in(array_keys(Ticket::AREAS))],
            'location' => 'required|string|max:100',
            'category' => ['required', Rule::in(array_keys(Ticket::categories()))],
            'title' => 'required|string|max:150',
            'description' => 'required|string|max:2000',
            'request_type_id' => 'required|integer|exists:request_types,id',
            'photo' => 'nullable|prohibits:photos|image|mimes:jpg,jpeg,png,webp|max:5120',
            'photos' => $request->routeIs('tickets.store') ? 'nullable|array|list|max:5|prohibits:photo' : 'prohibited',
            'photos.*' => 'required|file|image|mimes:jpg,jpeg,png,webp|max:5120|dimensions:max_width=10000,max_height=10000',
            'priority' => ['nullable', Rule::in(array_keys(Ticket::PRIORITIES))],
            'occupancy' => ['required_if:area,suites', 'nullable', Rule::in(['ocupado', 'livre'])],
            'important' => 'nullable|boolean',
            'due_at' => 'nullable|date_format:Y-m-d\TH:i',
        ], self::PHOTO_MESSAGES);
        $data['occupancy'] = $data['area'] === 'suites' ? $data['occupancy'] : 'na';
        $data['priority'] ??= 'media';
        $ticket = new Ticket($data);
        $ticket->hotel_location_id = $locationId;
        $ticket->user_id = $request->user()->id;
        $ticket->submission_key = $request->input('submission_key');
        $type = RequestType::query()->findOrFail($data['request_type_id']);
        $ticket = $opening->create(
            $ticket, $type, $request->file('photo'), OfflineDevice::fromSync($request), $data['photos'] ?? [], $user
        );

        return $this->created($request, $ticket);
    }

    private function created(Request $request, Ticket $ticket)
    {
        $destination = Ticket::visibleTo($request->user())->whereKey($ticket->id)->exists()
            ? 'tickets.show' : 'tickets.receipt';
        if ($request->routeIs('api.offline.store', 'assistant.confirm') || $request->expectsJson()) {
            return response()->json(['id' => $ticket->id, 'url' => route($destination, $ticket)], 201);
        }
        return redirect()->route($destination, $ticket)->with('success', 'Chamado registrado.');
    }

    public function receipt(Request $request, Ticket $ticket)
    {
        abort_unless((int) $ticket->user_id === $request->user()->id, 404);
        return view('ticket-receipt', compact('ticket'));
    }

    public function show(Request $request, Ticket $ticket)
    {
        $this->ensureVisible($request, $ticket);
        $ticket->load(['assignee', 'events.author', 'requester', 'approver', 'sector', 'requestType']);
        $ticket->loadExists([
            'assistantTurns as opened_with_ai' => fn (Builder $turns) => $turns
                ->where('tool', 'open_ticket')->where('outcome', 'executed'),
        ]);
        $ticket->opened_offline = $ticket->events->contains(fn ($event) =>
            $event->action === 'Chamado aberto' && $event->offline_device !== null);
        $available = $request->user()->managesSector($ticket)
            ? User::query()->employees()->where('active', true)->whereNotIn('role', ['recepcao'])->orderBy('name')->get()
            : collect();
        $assigneeSectors = $ticket->triage_required
            ? Sector::query()->whereIn('id', $available->pluck('sector_id')->filter()->unique())->pluck('name', 'id')
            : collect();

        $user = $request->user();
        $duplicateCandidates = $user->allows('tickets.close') && $user->managesSector($ticket) && $ticket->status !== 'concluida'
            ? Ticket::visibleTo($user)->whereKeyNot($ticket->id)->where('status', '!=', 'concluida')
                ->whereNull('duplicate_of_id')->latest('id')->limit(50)->get(['id', 'title'])
            : collect();
        $canViewDuplicate = $ticket->duplicate_of_id !== null
            && Ticket::visibleTo($user)->whereKey($ticket->duplicate_of_id)->exists();
        $detailSectors = $user->isAdmin() && $user->allows('tickets.edit') && $user->managesSector($ticket)
            ? Sector::query()->orderBy('name')->get(['id', 'name'])
            : collect();

        return view('show', compact('ticket', 'available', 'assigneeSectors', 'duplicateCandidates',
            'canViewDuplicate', 'detailSectors'));
    }

    public function photo(Request $request, Ticket $ticket, int $number = 1)
    {
        $this->ensureVisible($request, $ticket);
        $path = $ticket->openingPhotoPaths()[$number - 1] ?? null;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function attachment(Request $request, Ticket $ticket, int $event)
    {
        $this->ensureVisible($request, $ticket);
        $path = $ticket->events()->findOrFail($event)->attachment_path;
        abort_unless($path && Storage::disk('local')->exists($path), 404);
        return Storage::disk('local')->download($path);
    }

    private function ensureVisible(Request $request, Ticket $ticket): void
    {
        abort_unless(Ticket::visibleTo($request->user())->whereKey($ticket->id)->exists(), 404);
    }

    public function archive(Request $request, Ticket $ticket)
    {
        $this->ensureVisible($request, $ticket);
        abort_unless($request->user()->allows('tickets.delete') && $request->user()->managesSector($ticket), 403);

        // Old clients may still submit this route; never hide or delete the ticket.
        return redirect()->route('tickets.show', $request->boolean('modal')
            ? ['ticket' => $ticket, 'modal' => 1] : ['ticket' => $ticket])
            ->with('success', 'O chamado continua disponível. Use Fechar chamado para concluir o atendimento.');
    }

    public function update(Request $request, Ticket $ticket)
    {
        $user = $request->user();
        $this->ensureVisible($request, $ticket);
        $details = route('tickets.show', $request->boolean('modal')
            ? ['ticket' => $ticket, 'modal' => 1]
            : ['ticket' => $ticket]);
        try {
            $data = $request->validate([
                'action' => 'required|in:assumir,iniciar,aguardar,resolver,anotar,prazo,prioridade,atribuir,aprovar,devolver,duplicidade,triagem,reabrir,editar,editar_detalhes,fechar',
                'note' => 'required_if:action,aguardar,resolver,anotar,devolver,duplicidade,reabrir|nullable|string|max:2000',
                'minutes' => 'nullable|integer|min:0|max:10080',
                'due_at' => 'required_if:action,prazo|nullable|date_format:Y-m-d\TH:i',
                'priority' => ['required_if:action,prioridade,triagem', 'nullable',
                    Rule::in($request->input('action') === 'prioridade'
                        ? [...array_keys(Ticket::PRIORITIES), 'importante'] : array_keys(Ticket::PRIORITIES))],
                'assignee_id' => 'required_if:action,atribuir,triagem|nullable|integer',
                'duplicate_of_id' => 'required_if:action,duplicidade|nullable|integer|min:1',
                'title' => 'required_if:action,editar,editar_detalhes|nullable|string|max:150',
                'description' => 'required_if:action,editar,editar_detalhes|nullable|string|max:2000',
                'location' => 'required_if:action,editar_detalhes|nullable|string|max:100',
                'sector_id' => ['nullable', 'integer', 'exists:sectors,id'],
                'initial_status' => 'required_if:action,triagem|nullable|in:aguardando,andamento',
                'submission_key' => 'nullable|uuid',
                'attachment' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
            ], ['assignee_id.required_if' => 'Selecione o responsável pela resolução.']);
        } catch (ValidationException $exception) {
            throw $exception->redirectTo($details);
        }


        $attachmentPath = null;
        try {
            DB::transaction(function () use ($ticket, $user, $data, $request, $details, &$attachmentPath) {
                $action = $data['action'];
                $reference = null;
                if ($action === 'duplicidade') {
                    // Lock both in a single deterministic order so simultaneous A→B and B→A never form a cycle.
                    $locked = Ticket::visibleTo($user)->whereKey([$ticket->id, $data['duplicate_of_id']])
                        ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                    $current = $locked->get($ticket->id);
                    abort_unless($current, 404);
                    $reference = $locked->get((int) $data['duplicate_of_id']);
                } else {
                    $current = Ticket::visibleTo($user)->lockForUpdate()->findOrFail($ticket->id);
                }
                $before = $current->only(['priority', 'important', 'status', 'due_at', 'assignee_id', 'sector_id',
                    'category', 'complexity', 'triage_required', 'title', 'description', 'location', 'completed_at',
                    'approved_by', 'approved_at', 'resolved_at', 'duplicate_of_id', 'request_type_id']);
                abort_if($request->routeIs('api.offline.update') && ($action !== 'anotar' || empty($data['submission_key'])), 403);
                $permission = match ($action) {
                    'prazo' => 'tickets.deadline', 'prioridade' => 'tickets.priority',
                    'atribuir', 'triagem' => 'tickets.assign',
                    'aprovar', 'duplicidade', 'fechar' => 'tickets.close', 'devolver' => 'tickets.status',
                    'reabrir' => 'tickets.reopen', default => 'tickets.edit',
                };
                abort_unless($user->allows($permission), 403);
                if ($action === 'assumir') {
                    abort_unless($user->canClaim($current), 403);
                    abort_if($current->assignee_id || $current->status !== 'aguardando', 409, 'A tarefa já foi atribuída ou mudou de etapa.');
                } elseif ($permission !== 'tickets.edit') {
                    abort_unless($user->managesSector($current), 403);
                } elseif (in_array($action, ['editar', 'editar_detalhes'], true)) {
                    abort_unless($user->isAdmin() && $user->managesSector($current), 403);
                } else {
                    abort_unless((int) $current->assignee_id === (int) $user->id, 403);
                }
                if (!empty($data['submission_key']) && $current->events()->where('submission_key', $data['submission_key'])->where('user_id', $user->id)->exists()) {
                    return;
                }
                abort_if($current->status === 'concluida' && $action !== 'reabrir', 409, 'O chamado já foi encerrado.');
                abort_if($current->triage_required && !in_array($action,
                    ['triagem', 'atribuir', 'prioridade', 'prazo', 'editar', 'editar_detalhes', 'fechar', 'duplicidade', 'reabrir'], true),
                    409, 'Conclua a triagem antes de executar o chamado.');

                $employee = null;
                if (in_array($action, ['triagem', 'atribuir'], true)) {
                    $employee = User::query()->employees()->where('active', true)->where('role', '!=', 'recepcao')
                        ->lockForUpdate()->find($data['assignee_id']);
                    if (!$employee || !$employee->allows('tickets.edit')) {
                        throw ValidationException::withMessages([
                            'assignee_id' => 'Selecione um colaborador ativo com permissão para executar chamados.',
                        ])->redirectTo($details);
                    }
                    if (!$employee->sector_id) {
                        throw ValidationException::withMessages([
                            'assignee_id' => 'Esse colaborador não tem setor. Defina o setor em Cadastros → Funcionários.',
                        ])->redirectTo($details);
                    }
                }

                $note = $data['note'] ?? null;
                switch ($action) {
                    case 'editar':
                        $current->fill(['title' => $data['title'], 'description' => $data['description']]);
                        break;
                    case 'editar_detalhes':
                        $current->fill(['title' => $data['title'], 'description' => $data['description'], 'location' => $data['location']]);
                        if (array_key_exists('sector_id', $data) && (int) $data['sector_id'] !== (int) $current->sector_id) {
                            abort_unless($user->allows('tickets.assign') && $user->allows('tickets.all'), 403);
                            if ($data['sector_id'] === null) {
                                throw ValidationException::withMessages([
                                    'sector_id' => 'Selecione o setor responsável.',
                                ])->redirectTo($details);
                            }
                            $assigned = $current->assignee_id
                                ? User::query()->lockForUpdate()->find($current->assignee_id)
                                : null;
                            if ($assigned && (int) $assigned->sector_id !== (int) $data['sector_id']) {
                                throw ValidationException::withMessages([
                                    'sector_id' => 'O responsável atual pertence a outro setor. Ajuste o setor desse cadastro antes de mover o chamado.',
                                ])->redirectTo($details);
                            }
                            $current->sector_id = $data['sector_id'];
                            if ($current->requestType && (int) $current->requestType->sector_id !== (int) $current->sector_id) {
                                $current->request_type_id = null;
                            }
                        }
                        if (array_key_exists('due_at', $data) && $data['due_at'] !== $current->due_at?->format('Y-m-d\TH:i')) {
                            abort_unless(TicketPriority::canManageDeadline($user, $current), 403);
                            $current->due_at = $data['due_at'];
                        }
                        if (!$current->isDirty()) {
                            return;
                        }
                        break;
                    case 'reabrir':
                        abort_unless($current->status === 'concluida', 409);
                        $current->status = $current->assignee_id ? 'andamento' : 'aguardando';
                        $current->completed_at = $current->approved_at = $current->approved_by = $current->resolved_at = $current->duplicate_of_id = null;
                        break;
                    case 'triagem':
                        abort_unless($current->triage_required && TicketPriority::canManage($user, $current) &&
                            $user->allows('tickets.deadline') && $user->allows('tickets.status') && $user->allows('tickets.edit'), 403);
                        abort_unless($user->allows('tickets.all') || (int) $employee->sector_id === (int) $user->sector_id, 403);
                        abort_if($current->isImportant() && !TicketPriority::isHigh($data['priority']), 422,
                            'Chamados prioritários têm prioridade mínima Alta.');
                        $current->sector_id = $employee->sector_id;
                        if ($current->requestType && (int) $current->requestType->sector_id !== (int) $employee->sector_id) {
                            $current->request_type_id = null;
                        }
                        $hours = Operations::rules('sla')[$data['priority']] ?? null;
                        $deadline = $data['due_at'] ?? ($hours ? now()->addHours((int) $hours) : null);
                        if (!$deadline) {
                            throw ValidationException::withMessages(['due_at' => 'Informe um prazo ou configure um SLA para esta prioridade.'])->redirectTo($details);
                        }
                        $current->fill(['priority' => $data['priority'], 'due_at' => $deadline]);
                        $current->status = $data['initial_status'];
                        $current->triage_required = false;
                        if ($current->status === 'andamento') {
                            $current->started_at ??= now();
                        }
                        // A triagem e a atribuição são concluídas na mesma transação.
                    case 'atribuir':
                        abort_unless(in_array($current->status, ['aguardando', 'andamento'], true), 409);
                        if ((int) $employee->sector_id !== (int) $current->sector_id) {
                            throw ValidationException::withMessages([
                                'assignee_id' => 'Selecione um colaborador do setor deste chamado.',
                            ])->redirectTo($details);
                        }
                        if ($current->triage_required) {
                            $hours = Operations::rules('sla')[$current->priority] ?? null;
                            if (!$current->due_at && !$hours) {
                                throw ValidationException::withMessages([
                                    'assignee_id' => 'Defina um prazo ou configure o SLA antes de atribuir.',
                                ])->redirectTo($details);
                            }
                            $current->due_at ??= now()->addHours((int) $hours);
                            $current->triage_required = false;
                        }
                        $note = ($current->assignee?->name ?? 'Sem responsável').' → '.$employee->name;
                        $current->assignee_id = $employee->id;
                        $current->claimed_at = now();
                        Operations::notify($current, [$employee->id], 'Chamado atribuído a você');
                        break;
                    case 'assumir':
                        $current->assignee_id = $user->id;
                        $current->claimed_at = now();
                        break;
                    case 'iniciar':
                        abort_unless($current->status === 'aguardando', 409);
                        $current->status = 'andamento';
                        $current->started_at ??= now();
                        break;
                    case 'aguardar':
                        abort_unless($current->status === 'andamento', 409);
                        $current->status = 'aguardando';
                        break;
                    case 'resolver':
                        abort_unless($current->status === 'andamento', 409);
                        $current->status = 'resolvida';
                        $current->resolved_at = now();
                        break;
                    case 'aprovar':
                        abort_unless($current->status === 'resolvida', 409);
                        $current->status = 'concluida';
                        $current->approved_by = $user->id;
                        $current->approved_at = $current->completed_at = now();
                        break;
                    case 'devolver':
                        abort_unless($current->status === 'resolvida', 409);
                        $current->status = 'andamento';
                        $current->resolved_at = null;
                        break;
                    case 'fechar':
                        abort_unless(in_array($current->status, ['aguardando', 'andamento', 'resolvida'], true), 409);
                        $current->status = 'concluida';
                        $current->completed_at = now();
                        break;
                    case 'duplicidade':
                        if (!$reference || $reference->id === $current->id || $reference->status === 'concluida' || $reference->duplicate_of_id !== null) {
                            throw ValidationException::withMessages([
                                'duplicate_of_id' => 'Selecione outro chamado aberto, disponível e que não seja uma duplicidade.',
                            ])->redirectTo($details);
                        }
                        $current->status = 'concluida';
                        $current->duplicate_of_id = $reference->id;
                        $current->completed_at = now();
                        $note = 'Referência #'.$reference->id.' · '.$note;
                        break;
                    case 'prioridade':
                        abort_unless(TicketPriority::canManageDetail($user, $current), 403);
                        $chosen = $data['priority'];
                        $guest = $current->origin === 'hospede';
                        abort_if($guest && $chosen !== 'importante' && !TicketPriority::isHigh($chosen), 422,
                            'Chamados de hóspedes têm prioridade mínima Alta.');
                        $current->important = $guest || $chosen === 'importante';
                        $current->priority = $chosen === 'importante' ? TicketPriority::elevated($current->priority) : $chosen;
                        if (!$current->isDirty(['priority', 'important'])) {
                            return;
                        }
                        $note = Ticket::PRIORITIES[$before['priority']].' → '.Ticket::PRIORITIES[$current->priority];
                        if ((bool) $before['important'] !== (bool) $current->important) {
                            $note .= $current->important ? ' · Marcado como importante' : ' · Marcação de importante removida';
                        }
                        break;
                    case 'prazo':
                        abort_unless(TicketPriority::canManageDeadline($user, $current), 403);
                        $current->due_at = $data['due_at'];
                        $note = $current->due_at->format('d/m/Y H:i');
                        break;
                    case 'anotar':
                        abort_if($current->status === 'resolvida', 409);
                        break;
                }

                $labels = [
                    'assumir' => 'Chamado assumido', 'atribuir' => 'Responsável atualizado', 'iniciar' => 'Atendimento iniciado',
                    'aguardar' => 'Colocado em espera', 'resolver' => 'Resolução informada', 'anotar' => 'Atualização registrada',
                    'aprovar' => 'Conclusão aprovada', 'devolver' => 'Devolvido para correção', 'duplicidade' => 'Encerrado por duplicidade',
                    'prioridade' => 'Prioridade alterada', 'prazo' => 'Prazo alterado',
                    'triagem' => 'Triagem concluída e responsável definido', 'reabrir' => 'Chamado reaberto',
                    'editar' => 'Chamado editado', 'editar_detalhes' => 'Detalhes do chamado editados', 'fechar' => 'Chamado encerrado',
                ];
                $current->save();
                if ($request->hasFile('attachment')) {
                    abort_unless($action === 'anotar', 422);
                    $attachmentPath = $request->file('attachment')->store('andamentos', 'local');
                    if (!$attachmentPath) {
                        throw new \RuntimeException('Falha ao armazenar o anexo.');
                    }
                }
                $event = $current->events()->make([
                    'user_id' => $user->id, 'action' => $labels[$action], 'note' => $note,
                    'minutes' => in_array($action, ['anotar', 'resolver', 'aguardar'], true) ? ($data['minutes'] ?? 0) : 0,
                ]);
                $event->submission_key = $data['submission_key'] ?? null;
                $event->attachment_path = $attachmentPath;
                $event->offline_device = OfflineDevice::fromSync($request);
                $event->save();
                $changed = $current->getChanges();
                $fields = array_intersect_key($before, $changed);
                Operations::audit($user, 'ticket.'.$action, $current->id, [
                    'before' => $fields, 'after' => $current->only(array_keys($fields)), 'event' => $event->id,
                ]);
            });
        } catch (\Throwable $error) {
            if ($attachmentPath) {
                Storage::disk('local')->delete($attachmentPath);
            }
            throw $error;
        }

        if ($request->routeIs('api.offline.update', 'assistant.confirm') || $request->expectsJson()) {
            return response()->json(['id' => $ticket->id, 'url' => route('tickets.show', $ticket)]);
        }
        return redirect()->to($details)->with('success', 'Atualização registrada.');
    }
}
