<section class="surface p-3 mb-3">
    <h2 class="h5">Triagem do chamado</h2>
    <form method="post" action="{{ route('tickets.update', request()->boolean('modal') ? ['ticket' => $ticket, 'modal' => 1] : ['ticket' => $ticket]) }}" class="row g-3">
        @csrf
        @php
            $eligible = $available->filter(fn ($employee) => $assigneeSectors->has($employee->sector_id) && $employee->allows('tickets.edit')
                && ($user->allows('tickets.all') || (int) $employee->sector_id === (int) $user->sector_id));
        @endphp
        <label class="col-md-6">Responsável pela resolução
            <select class="form-select" name="assignee_id" aria-describedby="triage-assignee-help" @disabled($eligible->isEmpty()) required>
                <option value="">Selecione</option>
                @foreach($eligible as $employee)
                    <option value="{{ $employee->id }}" @selected((int) old('assignee_id') === $employee->id)>{{ $employee->name }} · {{ $assigneeSectors->get($employee->sector_id) }}</option>
                @endforeach
            </select>
            <small id="triage-assignee-help">{{ $eligible->isEmpty()
                ? 'Não há colaboradores aptos com setor vinculado. Confira o cadastro de funcionários.'
                : 'O setor do chamado será definido pelo cadastro do colaborador.' }}</small>
        </label>
        <label class="col-md-6">Prioridade
            <select class="form-select" name="priority" required>
                @foreach(\App\Models\Ticket::PRIORITIES as $key => $label)
                    @continue($ticket->isImportant() && !\App\Services\TicketPriority::isHigh($key))
                    <option value="{{ $key }}" @selected(old('priority', $ticket->priority) === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label class="col-md-6">Prazo
            <input class="form-control" type="datetime-local" name="due_at" value="{{ old('due_at') }}">
            <small>Deixe em branco para usar o SLA da prioridade, quando configurado.</small>
        </label>
        <label class="col-md-6">Status inicial
            <select class="form-select" name="initial_status" required>
                <option value="aguardando" @selected(old('initial_status') === 'aguardando')>Aguardando início</option><option value="andamento" @selected(old('initial_status') === 'andamento')>Em andamento</option>
            </select>
        </label>
        <div><button class="btn btn-primary" name="action" value="triagem" @disabled($eligible->isEmpty())>Encaminhar para execução</button></div>
    </form>
</section>
