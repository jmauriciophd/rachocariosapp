<div class="ticket-photo-intake " @if($allowsPhotos) data-ticket-photos @endif>
    <label class="form-label" for="title">{{ $titleLabel }}</label>
    <div class="ticket-photo-title-row">
        <input class="form-control" id="title" name="title" value="{{ old('title') }}" maxlength="150" @if($withSuggestions) aria-controls="intake-title-suggestions" aria-expanded="false" autocomplete="off" @endif required>
        @if($allowsPhotos)
            <div class="ticket-photo-anchor" data-photo-tools hidden>
                <input type="file" data-photo-camera accept="image/jpeg,image/png,image/webp" capture="environment" hidden>
                <button type="button" class="btn btn-outline-secondary ticket-photo-toggle" data-photo-toggle aria-label="Anexar fotos" aria-expanded="false" aria-controls="intake-photo-options" title="Anexar fotos">
                    <svg width="21" height="21" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21.4 11.6 12 21a5.2 5.2 0 0 1-7.4-7.4L15 3.2a3.5 3.5 0 0 1 5 5L9.6 18.6a1.8 1.8 0 0 1-2.5-2.5l9.5-9.5"/></svg>
                </button>
                <div id="intake-photo-options" class="ticket-photo-options" data-photo-options hidden>
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="btn btn-sm btn-outline-primary" data-photo-source="camera">
                            <svg width="18" height="18" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 6h4l2-2h4l2 2h4a2 2 0 0 1 2 2v11H2V8a2 2 0 0 1 2-2Z"/><circle cx="12" cy="12.5" r="3.5"/></svg>
                            Câmera
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-primary" data-photo-source="gallery">
                            <svg width="18" height="18" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8" cy="8" r="1.5"/><path d="m21 16-5-5L6 21"/></svg>
                            Galeria
                        </button>
                    </div>
                    <p class="form-text mb-0">Até 5 fotos de 5 MB cada. JPG, PNG ou WebP.</p>
                    <p class="form-text mb-0 ticket-photo-drop-tip">No computador, também dá para arrastar fotos para o formulário.</p>
                </div>
            </div>
        @endif
    </div>
    @if($allowsPhotos)
        <div class="mt-2" data-photo-native>
            <label class="form-label" for="intake-photos">Selecionar fotos (opcional)</label>
            <p id="intake-photo-rules" class="form-text mt-0">Até 5 fotos de 5 MB cada. JPG, PNG ou WebP.</p>
            <input class="form-control" type="file" id="intake-photos" name="photos[]" accept="image/jpeg,image/png,image/webp" aria-describedby="intake-photo-rules" multiple>
        </div>
        <div class="ticket-photo-summary mt-2" data-photo-summary hidden>
            <p class="form-text my-1" data-photo-status role="status"></p>
            <p class="small text-danger my-1" data-photo-error role="alert" hidden></p>
            <ul class="ticket-photo-previews list-unstyled mb-0" data-photo-previews aria-label="Prévia das fotos selecionadas" hidden></ul>
        </div>
    @endif
</div>
