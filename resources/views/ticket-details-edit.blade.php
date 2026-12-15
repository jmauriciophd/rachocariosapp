<details class="ticket-details-edit" @if(old('action') === 'editar_detalhes' && $errors->any()) open @endif>
    <summary class="btn btn-sm btn-outline-primary ticket-details-edit-toggle" aria-label="Editar detalhes" title="Editar detalhes">
        @include('icon', ['icon' => 'edit'])
    </summary>
    <form method="post" action="{{ $updateUrl }}" class="ticket-details-edit-form">
        @csrf
        <input type="hidden" name="action" value="editar_detalhes">
        <h2 class="h6 mb-2">Editar detalhes</h2>
        <div class="ticket-details-edit-grid">
            <label class="ticket-details-edit-wide">Título
                <input class="form-control" name="title" maxlength="150" value="{{ old('title', $ticket->title) }}" required>
            </label>
            <label class="ticket-details-edit-wide">Descrição
                <textarea class="form-control" name="description" rows="3" maxlength="2000" required>{{ old('description', $ticket->description) }}</textarea>
            </label>
            <label>Local
                <input class="form-control" name="location" maxlength="100" value="{{ old('location', $ticket->location) }}" required>
            </label>
            <label>Setor
                <select class="form-select" name="sector_id" @disabled(!$user->allows("tickets.assign"))>
                    <option value="">Selecione</option>
                    @foreach($detailSectors ?? [] as $sector)
                        <option value="{{ $sector->id }}" @selected((string) old('sector_id', $ticket->sector_id) === (string) $sector->id)>{{ $sector->name }}</option>
                    @endforeach
                </select>
            </label>
            @if($canDeadline)
                <label>Prazo
                    <input class="form-control" type="datetime-local" name="due_at" value="{{ old('action') === 'editar_detalhes' ? old('due_at') : $ticket->due_at?->format('Y-m-d\TH:i') }}">
                </label>
            @endif
        </div>
        <button class="btn btn-sm btn-primary mt-2">Salvar alterações</button>
    </form>
</details>
