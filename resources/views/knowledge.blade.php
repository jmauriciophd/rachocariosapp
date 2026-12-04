@extends('layout')
@section('title', 'Base de conhecimento')
@section('content')
<h1 class="h2">Base de conhecimento</h1>
@php
    $searchChoices = [];
    foreach (\App\Models\KnowledgeArticle::KINDS as $kindKey => $kindLabel) {
        $searchChoices[] = [$kindLabel, null, route('knowledge.index', ['kind' => $kindKey])];
    }
    foreach ($articles->getCollection()->take(3) as $suggestedArticle) {
        $searchChoices[] = [\Illuminate\Support\Str::limit($suggestedArticle->title, 50), $suggestedArticle->title, null];
    }
@endphp
<form method="get" class="surface p-3 mb-3">
    @if($kind)
        <input type="hidden" name="kind" value="{{ $kind }}">
        <p class="small mb-2">Tipo: {{ \App\Models\KnowledgeArticle::KINDS[$kind] }} · <a href="{{ route('knowledge.index', ['q' => $term]) }}">Buscar em todos os tipos</a></p>
    @endif
    @include('search-composer', [
        'searchId' => 'knowledge-q',
        'searchLabel' => 'Pesquisar na base de conhecimento',
        'searchHint' => 'Sugestões de tipos e documentos',
        'searchPlaceholder' => 'Título, assunto ou palavra do documento',
        'searchValue' => $term,
        'searchMax' => 150,
        'searchChoices' => $searchChoices,
    ])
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
