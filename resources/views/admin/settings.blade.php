@extends('admin.layout', ['title' => 'Website & huisstijl'])

@section('content')
    <form class="editor" method="post" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <fieldset class="panel grid gap-6">
            <legend>Startpagina</legend>
            @include('admin.partials.field', ['name' => 'brand', 'label' => 'Bedrijfsnaam', 'limit' => 120, 'value' => $settings->brand])
            @include('admin.partials.field', ['name' => 'tagline', 'label' => 'Slogan', 'limit' => 120, 'value' => $settings->tagline])
            @include('admin.partials.field', ['name' => 'intro', 'label' => 'Introductie', 'type' => 'textarea', 'rows' => 3, 'limit' => 500, 'value' => $settings->intro])
            @include('admin.partials.field', ['name' => 'about', 'label' => 'Over mij', 'type' => 'textarea', 'limit' => 5000, 'value' => $settings->about])
        </fieldset>
        <div class="grid gap-8 lg:row-span-3">
            @include('admin.partials.image', ['name' => 'logo', 'label' => 'Logo', 'current' => $settings->logo])
            @include('admin.partials.image', ['name' => 'portrait', 'label' => 'Profielfoto', 'current' => $settings->portrait])
        </div>
        <fieldset class="panel grid gap-5">
            <legend>Showreel</legend>
            @if($settings->showreel)
                <div>
                    <a class="link" href="{{ $settings->showreel }}" rel="noreferrer" target="_blank">
                        Huidige showreel openen <span class="sr-only">in een nieuw tabblad</span><x-icon name="external"/>
                    </a>
                    <p class="meta">Laat de velden leeg om de showreel te behouden. Een nieuw bestand of een nieuwe link vervangt de huidige showreel.</p>
                    <label class="check">
                        <input type="checkbox" name="remove_showreel" id="remove_showreel" value="1" @checked(old('remove_showreel'))
                            @error('remove_showreel') aria-invalid="true" aria-describedby="error-remove_showreel" @enderror>
                        Showreel verwijderen
                    </label>
                    @error('remove_showreel')<p class="invalid" id="error-remove_showreel">{{ $message }}</p>@enderror
                </div>
            @endif
            <div class="field">
                <label for="showreel_upload">Video uploaden <span>(optioneel)</span></label>
                <input type="file" id="showreel_upload" name="showreel_upload" class="control" accept="video/mp4,.mp4"
                    aria-describedby="hint-showreel_upload @error('showreel_upload')error-showreel_upload @enderror"
                    @error('showreel_upload') aria-invalid="true" @enderror>
                <small id="hint-showreel_upload">MP4 tot 80 MB, bij voorkeur H.264. De video krijgt een openbare link. De banner herhaalt de eerste 20 seconden zonder geluid. Kortere video's spelen telkens helemaal af.</small>
                @error('showreel_upload')<p class="invalid" id="error-showreel_upload">{{ $message }}</p>@enderror
            </div>
            @include('admin.partials.field', ['name' => 'showreel', 'label' => 'Of nieuwe videolink', 'type' => 'url', 'hint' => 'Gebruik een HTTPS-link naar een openbaar MP4-bestand, YouTube of Vimeo. YouTube en Vimeo spelen alleen na een klik.', 'limit' => 2048, 'optional' => true])
        </fieldset>
        <fieldset class="panel grid gap-6">
            <legend>Contact</legend>
            <div class="grid gap-6 md:grid-cols-2">
                @include('admin.partials.field', ['name' => 'email', 'label' => 'Openbaar e-mailadres', 'type' => 'email', 'limit' => 254, 'value' => $settings->email])
                @include('admin.partials.field', ['name' => 'phone', 'label' => 'Telefoonnummer', 'type' => 'tel', 'limit' => 32, 'value' => $settings->phone, 'optional' => true])
            </div>
            @include('admin.partials.field', ['name' => 'domain', 'label' => 'Domeinnaam', 'hint' => 'Alleen ter informatie. Deze instelling registreert of koppelt geen domein.', 'limit' => 253, 'value' => $settings->domain, 'optional' => true])
        </fieldset>
        <div class="flex flex-wrap items-center gap-6 col-span-full">
            <button class="button">Wijzigingen opslaan</button>
            <a class="link" href="{{ route('admin.index') }}">Annuleren</a>
        </div>
    </form>
@endsection
