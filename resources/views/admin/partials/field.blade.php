<div class="field">
    <div class="flex flex-wrap items-baseline justify-between gap-x-4">
        <label for="{{ $name }}">{{ $label }} @if($optional ?? false)<span>(optioneel)</span>@endif</label>
        @if(($type ?? 'text') === 'textarea')
            <small class="tabular-nums" data-counter hidden></small>
        @endif
    </div>
    @php($description = trim((isset($hint) ? 'hint-'.$name : '').($errors->has($name) ? ' error-'.$name : '')))
    @if(($type ?? 'text') === 'textarea')
        <textarea class="control" id="{{ $name }}" name="{{ $name }}" maxlength="{{ $limit }}" rows="{{ $rows ?? 4 }}" @required(!($optional ?? false))
            @error($name) aria-invalid="true" @enderror
            @if($description) aria-describedby="{{ $description }}" @endif>{{ is_scalar(old($name, $value ?? '')) ? old($name, $value ?? '') : '' }}</textarea>
    @else
        <div class="input-group">
            <input class="control" id="{{ $name }}" name="{{ $name }}" type="{{ $type ?? 'text' }}" maxlength="{{ $limit }}" @required(!($optional ?? false))
                @if(($type ?? '') !== 'password') value="{{ is_scalar(old($name, $value ?? '')) ? old($name, $value ?? '') : '' }}" @endif
                @isset($autocomplete) autocomplete="{{ $autocomplete }}" @endisset
                @isset($inputmode) inputmode="{{ $inputmode }}" @endisset
                @isset($list) list="{{ $list }}" @endisset
                @error($name) aria-invalid="true" @enderror
                @if($description) aria-describedby="{{ $description }}" @endif>
            @if(($type ?? '') === 'password')
                <button class="input-tool" type="button" aria-controls="{{ $name }}" data-password-toggle hidden>
                    <span>Toon</span><span class="sr-only"> wachtwoord</span>
                </button>
            @elseif(isset($list))
                <button class="input-tool" type="button" aria-label="Alle categorieën tonen" tabindex="-1" data-suggestions-toggle hidden>
                    <svg class="icon" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                </button>
                <ul class="suggestions" id="{{ $name }}-suggestions" role="listbox" aria-label="Categorieën" hidden></ul>
            @endif
        </div>
    @endif
    @isset($hint)<small id="hint-{{ $name }}">{{ $hint }}</small>@endisset
    @error($name)<p id="error-{{ $name }}" class="invalid">{{ $message }}</p>@enderror
</div>
