<div data-quick-search>
    <label for="{{ $searchId }}" class="form-label">{{ $searchLabel }}</label>
    <div class="d-flex gap-2 mb-2">
        <input id="{{ $searchId }}" name="q" type="search" maxlength="{{ $searchMax ?? 100 }}" class="form-control"
               placeholder="{{ $searchPlaceholder }}" value="{{ $searchValue ?? '' }}" aria-controls="{{ $searchId }}-suggestions" aria-expanded="false" data-quick-query>
        <button class="btn btn-primary rounded-circle flex-shrink-0 p-2 lh-1" type="submit" title="{{ $searchLabel }}" aria-label="{{ $searchLabel }}">
            <svg width="24" height="24" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 19V5 M5 12l7-7 7 7"/></svg>
        </button>
    </div>
    <div id="{{ $searchId }}-suggestions" data-quick-suggestions class="mb-2" hidden>
        <p class="small text-secondary mb-1">{{ $searchHint ?? 'Sugestões de pesquisa' }}</p>
        @foreach($searchChoices as [$choiceLabel, $choiceTerm, $choiceUrl])
            @if($choiceUrl)
                <a class="btn btn-sm btn-outline-secondary me-1 mb-1" href="{{ $choiceUrl }}" data-quick-link>{{ $choiceLabel }}</a>
            @else
                <button type="button" class="btn btn-sm btn-outline-secondary me-1 mb-1" data-quick-term="{{ $choiceTerm }}">{{ $choiceLabel }}</button>
            @endif
        @endforeach
    </div>
</div>
@once
<script defer src="{{ asset('assets/ticket-quick-search.js') }}?v=2"></script>
@endonce
