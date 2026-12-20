@extends('admin.layout', ['title' => $category->exists ? 'Categorie bewerken' : 'Nieuwe categorie'])

@section('content')
    <form class="grid gap-6 max-w-3xl" method="post" action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}">
        @csrf
        @if($category->exists) @method('PUT') @endif
        <div class="panel grid gap-6">
            @include('admin.partials.field', ['name' => 'name', 'label' => 'Categorienaam', 'limit' => 80, 'value' => $category->name,
                'hint' => $category->exists ? 'De naam verandert ook bij alle gekoppelde projecten en concepten.' : 'Je kunt deze categorie straks kiezen bij elk project.'])
            @if($category->show_when_empty)
                <p class="meta">Na een naamswijziging is deze categorie alleen zichtbaar in het portfolio als er een gepubliceerd project aan gekoppeld is.</p>
            @endif
        </div>
        <div class="flex flex-wrap items-center gap-6">
            <button class="button">Categorie opslaan</button>
            <a class="link" href="{{ route('admin.categories.index') }}">Annuleren</a>
        </div>
    </form>
    @if($category->exists)
        @if($category->projects_count)
            <p class="meta mt-6">Wil je deze categorie verwijderen? Kies eerst een andere categorie voor de <a class="link" href="{{ route('admin.index') }}">gekoppelde projecten</a>, ook voor concepten.</p>
        @else
            @include('admin.partials.delete', ['item' => 'Categorie', 'action' => route('admin.categories.destroy', $category)])
        @endif
    @endif
@endsection
