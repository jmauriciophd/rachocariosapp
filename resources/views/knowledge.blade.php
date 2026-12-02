@extends('layout')
@section('title', 'Base de conhecimento')
@section('content')
<h1 class="h2">Base de conhecimento</h1>
<form method="get" class="d-flex gap-2 mb-3">
    <input class="form-control" name="q" value="{{ $term }}" maxlength="150" aria-label="Pesquisar na base de conhecimento">
    <button class="btn btn-outline-primary">Pesquisar</button>
</form>
@if($manage)
    <details class="surface p-3 mb-3"><summary>Adicionar procedimento ou documento</summary>
        @include('knowledge-form', ['article' => null])
    </details>
@endif
@forelse($articles as $article)
    <details class="surface p-3 mb-3">
        <summary>{{ $article->title }} · {{ \App\Models\KnowledgeArticle::KINDS[$article->kind] }} @if(!$article->published) · Rascunho @endif</summary>
        <div class="notes mt-2">{{ $article->body }}</div>
        @if($article->file_path)<a href="{{ route('knowledge.download', $article) }}">Baixar {{ $article->file_name }}</a>@endif
        @if($manage)<details class="mt-3"><summary>Editar publicação</summary>@include('knowledge-form')</details>@endif
    </details>
@empty
    <p>Nenhum documento encontrado.</p>
@endforelse
{{ $articles->links('pagination::bootstrap-5') }}
@endsection
