<fieldset class="panel grid gap-5" data-image-field aria-describedby="{{ $name }}-conflict">
    <legend>{{ $label }}</legend>
    @if($name === 'image')
        <figure class="project-sample" data-project-preview hidden>
            <figcaption class="meta">Voorbeeld in je portfolio</figcaption>
            <div class="sample-cover">
                <img src="/logo.webp" width="360" height="203" alt="" data-fallback>
                <span data-link-notice hidden>Extern beeld zichtbaar na opslaan</span>
                <span class="sample-category"></span>
                <span class="sample-action" aria-hidden="true"><x-icon name="play"/><x-icon name="external"/></span>
            </div>
            <strong class="sample-title"></strong>
            <p class="sample-role"></p>
        </figure>
    @endif
    @if($current)
        <img class="preview" src="{{ $current }}" alt="Huidig beeld voor {{ $label }}" width="360" height="203" referrerpolicy="no-referrer">
        @if($current !== '/logo.webp')
            <label class="check">
                <input type="checkbox" name="remove_{{ $name }}" id="remove_{{ $name }}" value="1" @checked(old('remove_'.$name))
                    @error('remove_'.$name) aria-invalid="true" aria-describedby="error-remove_{{ $name }}" @enderror>
                {{ $name === 'logo' ? 'Standaardlogo herstellen' : 'Afbeelding verwijderen' }}
            </label>
            @error('remove_'.$name)<p class="invalid" id="error-remove_{{ $name }}">{{ $message }}</p>@enderror
        @endif
    @endif
    <div class="field" data-image-upload>
        <div class="dropzone">
            <label for="{{ $name }}_upload">
                <svg class="icon" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 16V3m-6 6 6-6 6 6M3 15v4a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-4"/></svg>
                Afbeelding uploaden
            </label>
            <span class="meta" hidden>Sleep hierheen of kies een bestand</span>
            <input type="file" name="{{ $name }}_upload" id="{{ $name }}_upload" accept="image/jpeg,image/png,image/webp"
                   aria-describedby="{{ $name }}-hint {{ $name }}-status @error($name.'_upload'){{ $name }}-error @enderror" @error($name.'_upload') aria-invalid="true" @enderror>
        </div>
        <small id="{{ $name }}-hint">JPG, PNG of WebP tot 2 MB en 4096 × 4096 px.</small>
        @error($name.'_upload')<p id="{{ $name }}-error" class="invalid">{{ $message }}</p>@enderror
        <p role="status" class="meta" id="{{ $name }}-status"></p>
        <button type="button" class="link self-start" hidden>Selectie wissen</button>
    </div>
    @include('admin.partials.field', ['name' => $name, 'label' => 'Of nieuwe afbeeldingslink', 'type' => 'url', 'hint' => 'Gebruik een openbare HTTPS-link.', 'limit' => 2048, 'optional' => true])
    <p class="invalid" role="status" id="{{ $name }}-conflict" data-conflict></p>
</fieldset>
