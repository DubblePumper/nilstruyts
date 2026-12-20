@extends('admin.layout', ['title' => $project->exists ? 'Project bewerken' : 'Nieuw project'])

@section('content')
    <form class="editor" method="post" enctype="multipart/form-data" action="{{ $project->exists ? route('admin.projects.update', $project) : route('admin.projects.store') }}">
        @csrf
        @if($project->exists) @method('PUT') @endif
        <fieldset class="panel grid gap-6">
            <legend>Projectgegevens</legend>
            @include('admin.partials.field', ['name' => 'title', 'label' => 'Titel', 'limit' => 120, 'value' => $project->title])
            <div class="grid gap-6 md:grid-cols-2">
                @include('admin.partials.field', ['name' => 'category', 'label' => 'Categorie', 'list' => 'categories', 'hint' => 'Kies een categorie of typ een nieuwe. Nieuwe categorieën worden samen met het project opgeslagen.', 'limit' => 80, 'value' => $project->category, 'autocomplete' => 'off'])
                <datalist id="categories">
                    @foreach($categories as $category)<option value="{{ $category }}"></option>@endforeach
                </datalist>
                @include('admin.partials.field', ['name' => 'role', 'label' => 'Jouw rol', 'limit' => 160, 'value' => $project->role])
                @include('admin.partials.field', ['name' => 'year', 'label' => 'Jaar', 'limit' => 4, 'inputmode' => 'numeric', 'value' => $project->year, 'optional' => true])
                @include('admin.partials.field', ['name' => 'status', 'label' => 'Projectstatus', 'limit' => 120, 'value' => $project->status, 'optional' => true])
            </div>
            @include('admin.partials.field', ['name' => 'description', 'label' => 'Beschrijving', 'type' => 'textarea', 'limit' => 5000, 'value' => $project->description])
            @include('admin.partials.field', ['name' => 'video', 'label' => 'Videolink', 'type' => 'url', 'hint' => 'HTTPS-link naar een YouTube-video of -kanaal, een Vimeo-video of een openbaar MP4-bestand.', 'limit' => 2048, 'value' => $project->video, 'optional' => true])
        </fieldset>
        <div class="grid gap-8">
            @include('admin.partials.image', ['name' => 'image', 'label' => 'Projectbeeld', 'current' => $project->image])
            <fieldset class="panel">
                <legend>Publicatie</legend>
                <input type="hidden" name="is_published" value="0">
                <label class="check">
                    <input type="checkbox" role="switch" class="switch" id="is_published" name="is_published" value="1" @checked(old('is_published', $project->is_published))
                           aria-describedby="hint-is_published @error('is_published')error-is_published @enderror" @error('is_published') aria-invalid="true" @enderror>
                    Project tonen op de website
                </label>
                <small id="hint-is_published">
                    <span data-publication-hint>Schakel dit uit om het project als concept te bewaren.</span>
                    Geüploade afbeeldingen hebben altijd een openbare link.
                </small>
                @error('is_published')<p class="invalid" id="error-is_published">{{ $message }}</p>@enderror
            </fieldset>
        </div>
        <fieldset class="panel grid gap-5 col-span-full" data-gallery-editor>
            <legend>Fotogalerij</legend>
            <p>Voeg foto’s van je project of beelden achter de schermen toe. Zonder apart projectbeeld verschijnt de eerste foto ook in het portfolio en bij het delen van dit project.</p>
            @if ($project->gallery)
                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($project->gallery as $id => $photo)
                        <div class="field">
                            <img class="w-full aspect-video rounded-control object-contain bg-panel" src="{{ $photo['url'] }}" alt="{{ $photo['alt'] ?: 'Foto '.$loop->iteration }}" loading="lazy" width="360" height="203">
                            <label for="gallery_alt.{{ $id }}">Beschrijving foto {{ $loop->iteration }} <span>(optioneel)</span></label>
                            <input class="control" type="text" name="gallery_alt[{{ $id }}]" id="gallery_alt.{{ $id }}" maxlength="200"
                                   value="{{ old('gallery_alt.'.$id, $photo['alt']) }}"
                                   @error('gallery_alt.'.$id) aria-invalid="true" aria-describedby="error-alt-{{ $id }}" @enderror>
                            @error('gallery_alt.'.$id)<p class="invalid" id="error-alt-{{ $id }}">{{ $message }}</p>@enderror
                            <label class="check">
                                <input type="checkbox" name="remove_gallery[]" value="{{ $id }}" @checked(in_array($id, (array) old('remove_gallery', []), true))>
                                Foto {{ $loop->iteration }} verwijderen
                            </label>
                        </div>
                    @endforeach
                </div>
            @endif
            <div class="field">
                <label for="gallery_upload">Foto’s toevoegen <span>(optioneel)</span></label>
                <input class="control" type="file" id="gallery_upload" name="gallery_upload[]" multiple accept="image/jpeg,image/png,image/webp"
                       aria-describedby="gallery-hint gallery-size gallery-status gallery-errors" @if($errors->hasAny(['gallery_upload', 'gallery_upload.*'])) aria-invalid="true" @endif>
                <small id="gallery-hint">Maximaal 10 foto’s per keer en {{ $project::GALLERY_LIMIT }} per project. Beschrijf elke foto kort voor bezoekers die een schermlezer gebruiken.</small>
                <small id="gallery-size">JPG, PNG of WebP tot 2 MB en 4096 × 4096 px per foto. Je kunt beschrijvingen toevoegen na het opslaan.</small>
                <div id="gallery-errors" class="invalid">
                    @error('gallery_upload')<p>{{ $message }}</p>@enderror
                    @foreach($errors->get('gallery_upload.*') as $key => $messages)
                        <p id="{{ $key }}">{{ $messages[0] }}</p>
                    @endforeach
                </div>
                <p class="meta" role="status" id="gallery-status"></p>
                <button type="button" class="link self-start" hidden>Selectie wissen</button>
            </div>
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3" data-gallery-previews hidden></div>
            <template>
                <label class="field">
                    <canvas class="w-full aspect-video rounded-control object-contain bg-panel" aria-hidden="true"></canvas>
                    <span></span>
                    <input class="control" type="text" name="new_gallery_alt[]" maxlength="200">
                </label>
            </template>
        </fieldset>
        <div class="flex flex-wrap items-center gap-6 col-span-full">
            <button class="button">Project opslaan</button>
            <a class="link" href="{{ route('admin.index') }}">Annuleren</a>
        </div>
    </form>
    @if($project->exists)
        @include('admin.partials.delete', ['item' => 'Project', 'action' => route('admin.projects.destroy', $project)])
    @endif
@endsection
