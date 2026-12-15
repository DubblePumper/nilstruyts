<fieldset class="panel grid gap-6 md:grid-cols-2">
    <legend>{{ $label }}</legend>
    @if($current && $current !== '/logo.webp')
        <div class="md:col-span-2 flex items-center gap-5 flex-wrap">
            <img class="preview" src="{{ $current }}" alt="Huidige afbeelding" width="180" height="108" referrerpolicy="no-referrer">
            <label class="check">
                <input type="checkbox" name="remove_{{ $name }}" id="remove_{{ $name }}" value="1" @checked(old('remove_'.$name))>
                {{ $name === 'logo' ? 'Standaardlogo herstellen' : 'Afbeelding verwijderen' }}
            </label>
            @error('remove_'.$name)<p class="invalid">{{ $message }}</p>@enderror
        </div>
    @endif
    <div class="field" data-image-upload>
        <label for="{{ $name }}_upload">Afbeelding uploaden</label>
        <small id="{{ $name }}-hint">JPG, PNG of WebP tot 2 MB en 4096 × 4096 px.</small>
        <input type="file" name="{{ $name }}_upload" id="{{ $name }}_upload" accept="image/jpeg,image/png,image/webp"
               aria-describedby="{{ $name }}-hint @error($name.'_upload'){{ $name }}-error @enderror" @error($name.'_upload') aria-invalid="true" @enderror>
        @error($name.'_upload')<p id="{{ $name }}-error" class="invalid">{{ $message }}</p>@enderror
        <p role="status" class="meta"></p>
        <button type="button" class="link self-start" hidden>Selectie wissen</button>
    </div>
    @include('admin.field', ['name' => $name, 'label' => 'Of nieuwe afbeeldingslink', 'type' => 'url', 'hint' => 'Gebruik een openbare HTTPS-link.', 'limit' => 2048, 'optional' => true])
</fieldset>
