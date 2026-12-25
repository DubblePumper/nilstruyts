@props(['profiles'])

<ul class="social-links" aria-label="Sociale media">
    @foreach ($profiles as $network => $url)
        <li>
            <a href="{{ $url }}" data-profile="{{ $network }}" target="_blank" rel="me noopener noreferrer"
               aria-label="Nils Truyts op {{ $network === 'linkedin' ? 'LinkedIn' : ucfirst($network) }}" aria-description="Opent in een nieuw tabblad">
                <x-icon :name="$network"/>
            </a>
        </li>
    @endforeach
</ul>
