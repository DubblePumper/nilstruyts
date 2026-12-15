@extends('admin.layout', ['title' => 'Inloggen', 'heading' => 'Beheer.'])

@section('content')
    <p class="text-muted mb-5">Beveiligde omgeving voor je portfolio.</p>
    <form method="post" action="{{ route('admin.login') }}" class="grid gap-4">
        @csrf
        @include('admin.partials.field', ['name' => 'email', 'label' => 'E-mailadres', 'type' => 'email', 'limit' => 254, 'autocomplete' => 'username'])
        @include('admin.partials.field', ['name' => 'password', 'label' => 'Wachtwoord', 'type' => 'password', 'limit' => 72, 'autocomplete' => 'current-password'])
        <button class="button justify-self-start">Inloggen <x-icon name="arrow"/></button>
    </form>
@endsection
