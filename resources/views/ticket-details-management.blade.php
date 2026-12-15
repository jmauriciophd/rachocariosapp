<section class="ticket-details-card surface" aria-labelledby="ticket-manage-heading">
    <h2 class="h6 mb-2" id="ticket-manage-heading">Gerenciar chamado</h2>
    @if($ticket->triage_required)
        <p class="small text-secondary mb-2">Aguardando triagem. Defina o prazo ou configure o SLA antes de atribuir.</p>
    @endif
    <div class="ticket-details-management">
        @if($canAssign)
            @php($eligible = $available->where('sector_id', $ticket->sector_id)->filter(fn ($employee) => $employee->allows('tickets.edit')))
            <form method="post" action="{{ $updateUrl }}">@csrf
                <label class="form-label" for="manage-assignee">Responsável do setor</label>
                <select class="form-select" name="assignee_id" id="manage-assignee" required @disabled($eligible->isEmpty())>
                    <option value="">{{ $eligible->isEmpty() ? 'Nenhum responsável disponível' : 'Selecione' }}</option>
                    @foreach($eligible as $employee)
                        <option value="{{ $employee->id }}" @selected((int) old('assignee_id', $ticket->assignee_id) === $employee->id)>{{ $employee->name }}</option>
                    @endforeach
                </select>
                <button class="btn btn-sm btn-outline-primary" name="action" value="atribuir" @disabled($eligible->isEmpty())>Atribuir</button>
            </form>
        @endif
        @if($canPriority)
            @php($priorityChoice = $ticket->isImportant() ? 'importante' : $ticket->priority)
            <form method="post" action="{{ $updateUrl }}">@csrf
                <label class="form-label" for="manage-priority">Prioridade</label>
                <select class="form-select" id="manage-priority" name="priority" required @if($ticket->origin === 'hospede') aria-describedby="guest-priority-help" @endif>
                    @foreach(\App\Models\Ticket::PRIORITIES + ['importante' => 'Importante'] as $key => $label)
                        <option value="{{ $key }}" @selected(old('priority', $priorityChoice) === $key)
                            @disabled($ticket->origin === 'hospede' && in_array($key, ['baixa', 'media'], true))>{{ $label }}</option>
                    @endforeach
                </select>
                <button class="btn btn-sm btn-outline-primary" name="action" value="prioridade">Salvar prioridade</button>
                @if($ticket->origin === 'hospede')<small class="text-secondary" id="guest-priority-help">Importante por ser pedido de hóspede.</small>@endif
            </form>
        @endif
        @if($canDeadline)
            <form method="post" action="{{ $updateUrl }}">@csrf
                <label class="form-label" for="manage-deadline">Prazo</label>
                <input class="form-control" type="datetime-local" id="manage-deadline" name="due_at" value="{{ old('action') === 'prazo' ? old('due_at') : $ticket->due_at?->format('Y-m-d\TH:i') }}" required>
                <button class="btn btn-sm btn-outline-primary" name="action" value="prazo">Salvar prazo</button>
            </form>
        @endif
    </div>

    @if($canClose || $canReturn)
        <div class="ticket-details-decision">
            @if($canClose)
                <form method="post" action="{{ $updateUrl }}">@csrf
                    <button class="btn btn-sm btn-danger" name="action" value="fechar">Fechar chamado</button>
                </form>
                <details class="ticket-details-duplicate" @if(old('action') === 'duplicidade' && $errors->any()) open @endif>
                    <summary class="btn btn-sm btn-outline-secondary">Encerrar por duplicidade</summary>
                    <form method="post" action="{{ $updateUrl }}" class="ticket-details-decision-form">
                        @csrf
                        <input type="hidden" name="action" value="duplicidade">
                        <label class="form-label" for="duplicate_of_id">Protocolo de referência</label>
                        <input class="form-control mb-1" name="duplicate_of_id" id="duplicate_of_id" inputmode="numeric"
                            pattern="[0-9]+" maxlength="19" list="duplicate-protocols" value="{{ old('duplicate_of_id') }}"
                            aria-describedby="duplicate-protocol-help" required>
                        <datalist id="duplicate-protocols">
                            @foreach($duplicateCandidates as $reference)
                                <option value="{{ $reference->id }}">#{{ $reference->id }} · {{ $reference->title }}</option>
                            @endforeach
                        </datalist>
                        <p class="small text-secondary mb-2" id="duplicate-protocol-help">Selecione um da lista ou digite o número de outro chamado aberto.</p>
                        <label class="form-label" for="duplicate-note">Justificativa</label>
                        <textarea class="form-control mb-2" name="note" id="duplicate-note" maxlength="2000" required>{{ old('action') === 'duplicidade' ? old('note') : '' }}</textarea>
                        <button class="btn btn-sm btn-outline-secondary">Confirmar duplicidade</button>
                    </form>
                </details>
            @endif
            @if($canReturn)
                <details>
                    <summary class="btn btn-sm btn-outline-secondary">Devolver para atendimento</summary>
                    <form method="post" action="{{ $updateUrl }}" class="ticket-details-decision-form">@csrf
                        <label class="form-label d-block">O que falta corrigir?
                            <textarea class="form-control" name="note" maxlength="2000" required></textarea>
                        </label>
                        <button class="btn btn-sm btn-outline-primary" name="action" value="devolver">Devolver</button>
                    </form>
                </details>
            @endif
        </div>
    @endif
</section>
