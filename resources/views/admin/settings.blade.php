@extends('admin.layout', ['title' => 'Website & huisstijl'])

@section('content')
    <form class="grid gap-8" method="post" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <fieldset class="panel grid gap-6">
            <legend>Startpagina</legend>
            @include('admin.field', ['name' => 'brand', 'label' => 'Bedrijfsnaam', 'limit' => 120, 'value' => $settings->brand])
            @include('admin.field', ['name' => 'tagline', 'label' => 'Slogan', 'limit' => 120, 'value' => $settings->tagline])
            @include('admin.field', ['name' => 'intro', 'label' => 'Introductie', 'type' => 'textarea', 'rows' => 3, 'limit' => 500, 'value' => $settings->intro])
            @include('admin.field', ['name' => 'showreel', 'label' => 'Showreel', 'type' => 'url', 'hint' => 'HTTPS-link naar YouTube, Vimeo of een openbaar MP4-bestand.', 'limit' => 2048, 'value' => $settings->showreel, 'optional' => true])
            @include('admin.field', ['name' => 'about', 'label' => 'Over mij', 'type' => 'textarea', 'limit' => 5000, 'value' => $settings->about])
        </fieldset>
        @include('admin.image', ['name' => 'logo', 'label' => 'Logo', 'current' => $settings->logo])
        @include('admin.image', ['name' => 'portrait', 'label' => 'Profielfoto', 'current' => $settings->portrait])
        <fieldset class="panel grid gap-6">
            <legend>Contact</legend>
            <div class="grid gap-6 md:grid-cols-2">
                @include('admin.field', ['name' => 'email', 'label' => 'Openbaar e-mailadres', 'type' => 'email', 'limit' => 254, 'value' => $settings->email])
                @include('admin.field', ['name' => 'phone', 'label' => 'Telefoonnummer', 'type' => 'tel', 'limit' => 32, 'value' => $settings->phone, 'optional' => true])
            </div>
            @include('admin.field', ['name' => 'domain', 'label' => 'Domeinnaam', 'hint' => 'Alleen ter informatie. Deze instelling registreert of koppelt geen domein.', 'limit' => 253, 'value' => $settings->domain, 'optional' => true])
        </fieldset>
        <div class="flex flex-wrap items-center gap-6">
            <button class="button">Wijzigingen opslaan</button>
            <a class="link" href="{{ route('admin.index') }}">Annuleren</a>
        </div>
    </form>
@endsection
