<form method="post" enctype="multipart/form-data" action="{{ $article ? route('knowledge.edit', $article) : route('knowledge.save') }}" class="mt-3">
    @csrf
    <label class="d-block mb-2">Título<input class="form-control" name="title" maxlength="150" value="{{ $article?->title }}" required></label>
    <label class="d-block mb-2">Tipo
        <select class="form-select" name="kind">
            @foreach(\App\Models\KnowledgeArticle::KINDS as $key => $label)
                <option value="{{ $key }}" @selected($article?->kind === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </label>
    <label class="d-block mb-2">Texto<textarea class="form-control" name="body" rows="5" maxlength="80000">{{ $article?->body }}</textarea></label>
    <label class="d-block mb-2">Arquivo opcional<input class="form-control" type="file" name="document" accept=".pdf,.docx,.xlsx,.txt,.csv"></label>
    <label class="d-block mb-3">Situação<select class="form-select" name="published">
        <option value="1">Publicado para a equipe</option><option value="0" @selected($article && !$article->published)>Rascunho</option>
    </select></label>
    <button class="btn btn-primary">Salvar</button>
</form>
