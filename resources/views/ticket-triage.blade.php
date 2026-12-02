<section class="surface p-3 mb-3">
    <h2 class="h5">Triagem do chamado</h2>
    <form method="post" action="{{ route('tickets.update', request()->boolean('modal') ? ['ticket' => $ticket, 'modal' => 1] : ['ticket' => $ticket]) }}" class="row g-3">
        @csrf
        <label class="col-md-6">Área responsável
            <select class="form-select" name="sector_id" required>
                @foreach($sectors as $sector)
                    @continue(!$user->allows('tickets.all') && $sector->id !== $user->sector_id)
                    <option value="{{ $sector->id }}" @selected((int) old('sector_id', $ticket->sector_id) === $sector->id)>{{ $sector->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="col-md-6">Responsável pela resolução
            <select class="form-select" name="assignee_id" required>
                <option value="">Selecione</option>
                @foreach($available as $employee)
                    @continue(!$employee->sector_id || !$employee->allows('tickets.edit') || (!$user->allows('tickets.all') && $employee->sector_id !== $user->sector_id))
                    <option value="{{ $employee->id }}" @selected((int) old('assignee_id') === $employee->id)>{{ $employee->name }} · {{ $sectors->firstWhere('id', $employee->sector_id)?->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="col-md-4">Prioridade
            <select class="form-select" name="priority" required>
                @foreach(\App\Models\Ticket::PRIORITIES as $key => $label)
                    @continue($ticket->origin === 'hospede' && !in_array($key, ['alta', 'critica']))
                    <option value="{{ $key }}" @selected(old('priority', $ticket->priority) === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label class="col-md-4">Categoria
            <select class="form-select" name="category" required>
                @foreach(\App\Models\Ticket::categories() as $key => $label)
                    <option value="{{ $key }}" @selected(old('category', $ticket->category) === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label class="col-md-4">Complexidade
            <select class="form-select" name="complexity" required>
                <option value="baixa">Baixa</option><option value="media">Média</option><option value="alta">Alta</option>
            </select>
        </label>
        <label class="col-md-6">Prazo
            <input class="form-control" type="datetime-local" name="due_at" value="{{ old('due_at') }}">
            <small>Deixe em branco para usar o SLA da prioridade, quando configurado.</small>
        </label>
        <label class="col-md-6">Status inicial
            <select class="form-select" name="initial_status" required>
                <option value="aguardando">Aguardando início</option><option value="andamento">Em andamento</option>
            </select>
        </label>
        <div><button class="btn btn-primary" name="action" value="triagem">Encaminhar para execução</button></div>
    </form>
</section>
