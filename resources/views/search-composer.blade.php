<div class="rancho-search{{ !empty($searchCompact) ? ' rancho-search-compact' : '' }}" data-quick-search>
    <label for="{{ $searchId }}" class="form-label{{ !empty($searchCompact) ? ' visually-hidden rancho-search-label-hidden' : '' }}">{{ $searchLabel }}</label>
    <div class="rancho-search-row">
        <input id="{{ $searchId }}" name="{{ $searchName ?? 'q' }}" type="search" maxlength="{{ $searchMax ?? 100 }}" class="form-control rancho-search-input"
            @if(!empty($searchFormId)) form="{{ $searchFormId }}" @endif
            @if(!empty($searchPattern)) pattern="{{ $searchPattern }}" @endif
            placeholder="{{ $searchPlaceholder }}" value="{{ $searchValue ?? '' }}"
            @if(!empty($searchChoices)) aria-controls="{{ $searchId }}-suggestions" aria-expanded="false" @endif data-quick-query>
        <button class="btn btn-primary rancho-search-submit" type="submit" title="{{ $searchLabel }}" aria-label="{{ $searchLabel }}"
            @if(!empty($searchFormId)) form="{{ $searchFormId }}" @endif>
            @include('icon', ['icon' => 'search'])
        </button>
    </div>
    @if(config("hotel.canario_pilot") && auth()->user()?->active && app(\App\Services\LocalAiAccess::class)->enabled())
        <div class="canario-search-buttons" hidden data-canario-search-controls>
            <button type="button" data-canario-search="ask" class="btn btn-sm btn-outline-primary">Consultar Canário</button>
            <button type="button" data-canario-search="standard" class="btn btn-sm btn-link">Pesquisa padrão</button>
        </div>
    @endif
    @if(!empty($searchChoices))
        <div id="{{ $searchId }}-suggestions" data-quick-suggestions class="rancho-search-suggestions" hidden>
            <p class="small text-secondary mb-1">{{ $searchHint ?? 'Sugestões de pesquisa' }}</p>
            @foreach($searchChoices as [$choiceLabel, $choiceTerm, $choiceUrl])
                @if($choiceUrl)
                    <a class="btn btn-sm btn-outline-secondary me-1 mb-1" href="{{ $choiceUrl }}" data-quick-link>{{ $choiceLabel }}</a>
                @else
                    <button type="button" class="btn btn-sm btn-outline-secondary me-1 mb-1" data-quick-term="{{ $choiceTerm }}">{{ $choiceLabel }}</button>
                @endif
            @endforeach
        </div>
    @endif
</div>
@once
<script defer src="{{ asset('assets/ticket-quick-search.js') }}?v=3"></script>
@endonce
