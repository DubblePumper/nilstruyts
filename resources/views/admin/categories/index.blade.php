@extends('admin.layout', ['title' => 'Categorieën'])

@section('action')
    <a class="button" href="{{ route('admin.categories.create') }}"><x-icon name="plus"/> Nieuwe categorie</a>
@endsection

@section('content')
    <p class="meta mb-6">Kies bij elk project een categorie. Nieuwe categorieën verschijnen in het portfolio zodra je er een project in publiceert.</p>
    <div class="records">
        @forelse($categories as $category)
            <article class="row">
                <div class="min-w-0 flex-1">
                    <h2>{{ $category->name }}</h2>
                    <p class="meta mt-1">
                        {{ $category->projects_count }} {{ $category->projects_count === 1 ? 'project' : 'projecten' }}
                        @if($category->show_when_empty) · Ook zichtbaar zonder projecten @endif
                    </p>
                </div>
                <a class="button secondary" href="{{ route('admin.categories.edit', $category) }}">Bewerken<span class="sr-only"> {{ $category->name }}</span></a>
            </article>
        @empty
            <p class="panel">Je hebt nog geen categorieën toegevoegd.</p>
        @endforelse
    </div>
    @include('admin.partials.pages', ['items' => $categories])
@endsection
