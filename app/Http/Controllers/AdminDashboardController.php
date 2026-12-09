<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use Illuminate\Http\Request;

class AdminDashboardController
{
    public function index(Request $request)
    {
        abort_unless($request->user()->allows('reports.dashboard'), 403);
        $days = (int) ($request->validate(['dias' => 'nullable|in:7,30,90'])['dias'] ?? 30);
        $today = today();
        $start = $today->copy()->subDays($days - 1);
        $end = $today->copy()->addDay();
        $pending = Ticket::visibleTo($request->user())->where('status', '!=', 'concluida');
        $opened = Ticket::visibleTo($request->user())->where('created_at', '>=', $start)->where('created_at', '<', $end);
        $closed = Ticket::visibleTo($request->user())->where('status', 'concluida')->where('completed_at', '>=', $start)->where('completed_at', '<', $end);
        $periodStart = $start->toDateString();
        $periodEnd = $today->toDateString();
        $stats = [
            'Pendentes agora' => (clone $pending)->count(),
            'Atrasados agora' => (clone $pending)->where('due_at', '<', now())->count(),
            'Aguardando atendimento' => (clone $pending)->where('status', 'aguardando')->count(),
            'Encerrados no período' => (clone $closed)->count(),
        ];
        $statuses = (clone $pending)->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');
        $sectors = (clone $pending)->leftJoin('sectors', 'sectors.id', '=', 'tickets.sector_id')
            ->selectRaw('sectors.name, COUNT(*) AS total')->groupBy('sectors.id', 'sectors.name')->orderByDesc('total')->get();
        $urgent = (clone $pending)->with('sector')
            ->whereIn('status', ['aguardando', 'andamento'])
            ->where(fn ($query) => $query->whereIn('priority', ['alta', 'critica'])
                ->orWhere('due_at', '<', now())->orWhere(fn ($items) => $items->markedImportant()))
            ->withOpeningIndicators()->operationalOrder()->limit(8)->get();

        $openedByDay = $opened->selectRaw('DATE(created_at) AS day, COUNT(*) AS total')->groupByRaw('DATE(created_at)')->pluck('total', 'day');
        $closedByDay = $closed->selectRaw('DATE(completed_at) AS day, COUNT(*) AS total')->groupByRaw('DATE(completed_at)')->pluck('total', 'day');
        $bucketDays = $days === 7 ? 1 : ($days === 30 ? 5 : 15);
        $trend = [];
        for ($date = $start->copy(); $date->lt($end); $date->addDays($bucketDays)) {
            $openedCount = $closedCount = 0;
            $last = $date->copy()->addDays($bucketDays - 1);
            for ($day = $date->copy(); $day->lte($last); $day->addDay()) {
                $openedCount += (int) ($openedByDay[$day->toDateString()] ?? 0);
                $closedCount += (int) ($closedByDay[$day->toDateString()] ?? 0);
            }
            $trend[] = [
                'label' => $bucketDays === 1 ? $date->format('d/m') : $date->format('d/m').'–'.$last->format('d/m'),
                'opened' => $openedCount,
                'closed' => $closedCount,
            ];
        }

        return view('admin-dashboard', compact('days', 'stats', 'statuses', 'sectors', 'urgent', 'trend', 'periodStart', 'periodEnd'));
    }

    public function alerts(Request $request)
    {
        abort_unless($request->user()->isAdmin(), 403);

        $newTickets = Ticket::visibleTo($request->user())->latest('id')->limit(15)->get();
        $approvals = Ticket::visibleTo($request->user())->where('status', 'resolvida')->latest('resolved_at')->limit(10)->get();
        $late = Ticket::visibleTo($request->user())->where('status', '!=', 'concluida')->where('due_at', '<', now())->latest('due_at')->limit(10)->get();
        $format = static fn (Ticket $ticket, $date, string $kind, string $label) => [
            'key' => $kind.':'.$ticket->id.':'.$date?->timestamp,
            'label' => $label,
            'title' => '#'.$ticket->id.' · '.$ticket->title,
            'location' => $ticket->location,
            'date' => $date?->format('d/m H:i'),
            'timestamp' => $date?->timestamp ?? 0,
            'url' => route('tickets.show', $ticket),
        ];
        $alerts = collect([
            ...$newTickets->map(fn ($ticket) => $format($ticket, $ticket->created_at, 'novo', 'Novo chamado')),
            ...$approvals->map(fn ($ticket) => $format($ticket, $ticket->resolved_at, 'aprovacao', 'Para aprovação')),
            ...$late->map(fn ($ticket) => $format($ticket, $ticket->due_at, 'atraso', 'Prazo vencido')),
        ])->sortByDesc('timestamp')->take(20)->values();

        return response()->json($alerts)->header('Cache-Control', 'private, no-store');
    }
}
