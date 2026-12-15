@extends('admin.layout', ['title' => $project->exists ? 'Project bewerken' : 'Nieuw project'])

@section('content')
    <form class="grid gap-8" method="post" enctype="multipart/form-data" action="{{ $project->exists ? route('admin.projects.update', $project) : route('admin.projects.store') }}">
        @csrf
        @if($project->exists) @method('PUT') @endif
        <fieldset class="panel grid gap-6">
            <legend>Projectgegevens</legend>
            @include('admin.field', ['name' => 'title', 'label' => 'Titel', 'limit' => 120, 'value' => $project->title])
            <div class="grid gap-6 md:grid-cols-2">
                @include('admin.field', ['name' => 'category', 'label' => 'Categorie', 'list' => 'categories', 'limit' => 80, 'value' => $project->category])
                <datalist id="categories">
                    @foreach($categories as $category)<option value="{{ $category }}"></option>@endforeach
                </datalist>
                @include('admin.field', ['name' => 'role', 'label' => 'Jouw rol', 'limit' => 160, 'value' => $project->role])
                @include('admin.field', ['name' => 'year', 'label' => 'Jaar', 'limit' => 4, 'value' => $project->year, 'optional' => true])
                @include('admin.field', ['name' => 'status', 'label' => 'Projectstatus', 'limit' => 120, 'value' => $project->status, 'optional' => true])
            </div>
            @include('admin.field', ['name' => 'description', 'label' => 'Beschrijving', 'type' => 'textarea', 'limit' => 5000, 'value' => $project->description])
            @include('admin.field', ['name' => 'video', 'label' => 'Videolink', 'type' => 'url', 'hint' => 'HTTPS-link naar YouTube, Vimeo of een openbaar MP4-bestand.', 'limit' => 2048, 'value' => $project->video, 'optional' => true])
        </fieldset>
        @include('admin.image', ['name' => 'image', 'label' => 'Projectbeeld', 'current' => $project->image])
        <div>
            <input type="hidden" name="is_published" value="0">
            <label class="check">
                <input type="checkbox" id="is_published" name="is_published" value="1" @checked(old('is_published', $project->is_published))>
                Project tonen op de website
            </label>
            <small>Zonder vinkje blijft het project een concept. Geüploade afbeeldingen hebben een openbare link.</small>
        </div>
        <div class="flex flex-wrap items-center gap-6">
            <button class="button">Project opslaan</button>
            <a class="link" href="{{ route('admin.index') }}">Annuleren</a>
        </div>
    </form>
    @if($project->exists)
        @include('admin.delete', ['item' => 'Project', 'action' => route('admin.projects.destroy', $project)])
    @endif
@endsection
