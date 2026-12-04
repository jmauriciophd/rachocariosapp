<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><style>
body { font-family: DejaVu Sans, sans-serif; color: #204b42; font-size: 11pt; }
table { width: 100%; border-collapse: collapse; margin-bottom: 24px; }
th, td { padding: 7px; text-align: left; border-bottom: 1px solid #dbe4dc; }
</style></head><body>
<h1>Relatório de manutenção</h1>
<p>Rancho dos Canários · {{ now()->format('d/m/Y H:i') }}</p>
@if($periodStart)
<p>Chamados abertos de {{ $periodStart->format('d/m/Y') }} a {{ $periodEnd->format('d/m/Y') }} (últimos 30 dias).</p>
@else
<p>Chamados correspondentes aos filtros aplicados.</p>
@endif
<table><thead><tr><th>Indicador</th><th>Total</th></tr></thead><tbody>
@foreach(\App\Models\Ticket::statuses() as $key => $label)<tr><td>{{ $label }}</td><td>{{ $counts[$key] ?? 0 }}</td></tr>@endforeach
<tr><td>Atrasados</td><td>{{ $overdue }}</td></tr>
</tbody></table>
<h2>Tempo lançado por funcionário</h2>
<table><thead><tr><th>Funcionário</th><th>Minutos</th></tr></thead><tbody>
@forelse($hours as $entry)<tr><td>{{ $entry->name }}</td><td>{{ $entry->total }}</td></tr>
@empty<tr><td colspan="2">Sem lançamentos para os filtros selecionados.</td></tr>@endforelse
</tbody></table>
<h2>Chamados encontrados</h2>
@php($statusLabels = \App\Models\Ticket::statuses())
<table><thead><tr><th>Protocolo</th><th>Chamado</th><th>Status</th><th>Abertura</th></tr></thead><tbody>
@forelse($reportTickets as $ticket)
<tr><td>#{{ $ticket->id }}</td><td>{{ $ticket->title }}</td><td>{{ $statusLabels[$ticket->status] ?? $ticket->status }}</td><td>{{ $ticket->created_at?->format('d/m/Y H:i') }}</td></tr>
@empty<tr><td colspan="4">Nenhum chamado encontrado no recorte.</td></tr>@endforelse
</tbody></table>
</body></html>
