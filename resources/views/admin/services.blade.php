@extends('admin.layout', ['title' => 'Diensten'])

@section('action')
    <a class="button" href="{{ route('admin.services.create') }}"><span aria-hidden="true">＋</span> Nieuwe dienst</a>
@endsection

@section('content')
    <div class="grid gap-4">
        @forelse($services as $service)
            <article class="row">
                <div class="flex-1 min-w-48">
                    <h2>{{ $service->title }}</h2>
                    <p class="meta mt-1">{{ $service->description }}</p>
                </div>
                <a class="button secondary" href="{{ route('admin.services.edit', $service) }}">Bewerken<span class="sr-only"> {{ $service->title }}</span></a>
            </article>
        @empty
            <p class="panel">Je hebt nog geen diensten toegevoegd.</p>
        @endforelse
    </div>
    @include('admin.pages', ['items' => $services])
@endsection
