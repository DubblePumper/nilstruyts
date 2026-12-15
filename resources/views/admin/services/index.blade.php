@extends('admin.layout', ['title' => 'Diensten'])

@section('action')
    <a class="button" href="{{ route('admin.services.create') }}"><x-icon name="plus"/> Nieuwe dienst</a>
@endsection

@section('content')
    <div class="records">
        @forelse($services as $service)
            <article class="row">
                <div class="min-w-0 flex-1">
                    <h2>{{ $service->title }}</h2>
                    <p class="meta mt-1">{{ $service->description }}</p>
                </div>
                <a class="button secondary" href="{{ route('admin.services.edit', $service) }}">Bewerken<span class="sr-only"> {{ $service->title }}</span></a>
            </article>
        @empty
            <p class="panel">Je hebt nog geen diensten toegevoegd.</p>
        @endforelse
    </div>
    @include('admin.partials.pages', ['items' => $services])
@endsection
