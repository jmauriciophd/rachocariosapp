@extends('layout')
@section('title', 'Exportar relatório')
@section('content')
<section class="surface p-3">
    <h1 class="h2">O relatório tem mais de {{ $limit }} chamados</h1>
    <p>Nenhum PDF parcial foi gerado. Use um período menor ou aplique filtros para gerar o PDF.</p>
    @if($canExportCsv)
        <p>Para exportar todos os chamados deste recorte, volte aos relatórios e selecione <strong>Exportar CSV</strong>.</p>
    @endif
    <div class="d-flex flex-wrap gap-2">
        @if($reportUrl)
            <a class="btn btn-outline-primary" href="{{ $reportUrl }}">Voltar aos filtros</a>
        @endif
    </div>
</section>
@endsection
