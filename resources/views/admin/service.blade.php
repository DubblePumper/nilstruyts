@extends('admin.layout', ['title' => $service->exists ? 'Dienst bewerken' : 'Nieuwe dienst'])

@section('content')
    <form class="grid gap-6" method="post" action="{{ $service->exists ? route('admin.services.update', $service) : route('admin.services.store') }}">
        @csrf
        @if($service->exists) @method('PUT') @endif
        <div class="panel grid gap-6">
            @include('admin.field', ['name' => 'title', 'label' => 'Titel', 'limit' => 120, 'value' => $service->title])
            @include('admin.field', ['name' => 'description', 'label' => 'Beschrijving', 'type' => 'textarea', 'limit' => 1000, 'value' => $service->description])
        </div>
        <div class="flex flex-wrap items-center gap-6">
            <button class="button">Dienst opslaan</button>
            <a class="link" href="{{ route('admin.services.index') }}">Annuleren</a>
        </div>
    </form>
    @if($service->exists)
        @include('admin.delete', ['item' => 'Dienst', 'action' => route('admin.services.destroy', $service)])
    @endif
@endsection
