<div class="field">
    <label for="{{ $name }}">{{ $label }} @if($optional ?? false)<span> (optioneel)</span>@endif</label>
    @isset($hint)<small id="hint-{{ $name }}">{{ $hint }}</small>@endisset
    @if(($type ?? 'text') === 'textarea')
        <textarea id="{{ $name }}" name="{{ $name }}" maxlength="{{ $limit }}" rows="{{ $rows ?? 4 }}" @required(!($optional ?? false))
            @error($name) aria-invalid="true" aria-describedby="error-{{ $name }}" @else
            @isset($hint) aria-describedby="hint-{{ $name }}" @endisset @enderror>{{ is_scalar(old($name, $value ?? '')) ? old($name, $value ?? '') : '' }}</textarea>
    @else
        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type ?? 'text' }}" maxlength="{{ $limit }}" @required(!($optional ?? false))
            @if(($type ?? '') !== 'password') value="{{ is_scalar(old($name, $value ?? '')) ? old($name, $value ?? '') : '' }}" @endif
            @isset($autocomplete) autocomplete="{{ $autocomplete }}" @endisset
            @isset($list) list="{{ $list }}" @endisset
            @error($name) aria-invalid="true" aria-describedby="error-{{ $name }}" @else
            @isset($hint) aria-describedby="hint-{{ $name }}" @endisset @enderror>
    @endif
    @error($name)<p id="error-{{ $name }}" class="invalid">{{ $message }}</p>@enderror
</div>
