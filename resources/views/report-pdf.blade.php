<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><style>
body { font-family: DejaVu Sans, sans-serif; color: #204b42; font-size: 11pt; }
table { width: 100%; border-collapse: collapse; margin-bottom: 24px; }
th, td { padding: 7px; text-align: left; border-bottom: 1px solid #dbe4dc; }
</style></head><body>
<h1>Relatório de manutenção</h1>
<p>Rancho dos Canários · {{ now()->format('d/m/Y H:i') }}</p>
<table><thead><tr><th>Indicador</th><th>Total</th></tr></thead><tbody>
@foreach(\App\Models\Ticket::statuses() as $key => $label)<tr><td>{{ $label }}</td><td>{{ $counts[$key] ?? 0 }}</td></tr>@endforeach
<tr><td>Atrasados</td><td>{{ $overdue }}</td></tr>
</tbody></table>
<h2>Tempo lançado por funcionário</h2>
<table><thead><tr><th>Funcionário</th><th>Minutos</th></tr></thead><tbody>
@forelse($hours as $entry)<tr><td>{{ $entry->name }}</td><td>{{ $entry->total }}</td></tr>
@empty<tr><td colspan="2">Sem lançamentos para os filtros selecionados.</td></tr>@endforelse
</tbody></table>
</body></html>
