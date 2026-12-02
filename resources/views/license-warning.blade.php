@if($licencaStatus['mostrar_aviso'] ?? false)
    <p class="alert alert-danger py-2" role="status">
        A licença vence em {{ $licencaStatus['dias_restantes'] }} dia(s).
        Entre em contato com o fornecedor para renovar.
        <a class="alert-link" href="{{ route('licenca.show') }}">Inserir código</a>
    </p>
@endif
