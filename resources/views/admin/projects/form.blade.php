@extends('admin.layout', ['title' => $project->exists ? 'Project bewerken' : 'Nieuw project'])

@section('content')
    <form class="editor" method="post" enctype="multipart/form-data" action="{{ $project->exists ? route('admin.projects.update', $project) : route('admin.projects.store') }}">
        @csrf
        @if($project->exists) @method('PUT') @endif
        <fieldset class="panel grid gap-6">
            <legend>Projectgegevens</legend>
            @include('admin.partials.field', ['name' => 'title', 'label' => 'Titel', 'limit' => 120, 'value' => $project->title])
            <div class="grid gap-6 md:grid-cols-2">
                @include('admin.partials.field', ['name' => 'category', 'label' => 'Categorie', 'list' => 'categories', 'hint' => $categories->isEmpty() ? 'Typ een nieuwe categorie.' : 'Kies een categorie of typ een nieuwe.', 'limit' => 80, 'value' => $project->category, 'autocomplete' => 'off'])
                <datalist id="categories">
                    @foreach($categories as $category)<option value="{{ $category }}"></option>@endforeach
                </datalist>
                @include('admin.partials.field', ['name' => 'role', 'label' => 'Jouw rol', 'limit' => 160, 'value' => $project->role])
                @include('admin.partials.field', ['name' => 'year', 'label' => 'Jaar', 'limit' => 4, 'inputmode' => 'numeric', 'value' => $project->year, 'optional' => true])
                @include('admin.partials.field', ['name' => 'status', 'label' => 'Projectstatus', 'limit' => 120, 'value' => $project->status, 'optional' => true])
            </div>
            @include('admin.partials.field', ['name' => 'description', 'label' => 'Beschrijving', 'type' => 'textarea', 'limit' => 5000, 'value' => $project->description])
            @include('admin.partials.field', ['name' => 'video', 'label' => 'Videolink', 'type' => 'url', 'hint' => 'HTTPS-link naar YouTube, Vimeo of een openbaar MP4-bestand.', 'limit' => 2048, 'value' => $project->video, 'optional' => true])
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
        <div class="flex flex-wrap items-center gap-6 col-span-full">
            <button class="button">Project opslaan</button>
            <a class="link" href="{{ route('admin.index') }}">Annuleren</a>
        </div>
    </form>
    @if($project->exists)
        @include('admin.partials.delete', ['item' => 'Project', 'action' => route('admin.projects.destroy', $project)])
    @endif
@endsection
