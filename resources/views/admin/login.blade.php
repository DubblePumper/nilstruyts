@extends('admin.layout', ['title' => 'Inloggen'])

@section('content')
    <form method="post" action="{{ route('admin.login') }}" class="panel grid gap-6 max-w-lg">
        @csrf
        @include('admin.field', ['name' => 'email', 'label' => 'E-mailadres', 'type' => 'email', 'limit' => 254, 'autocomplete' => 'username'])
        @include('admin.field', ['name' => 'password', 'label' => 'Wachtwoord', 'type' => 'password', 'limit' => 72, 'autocomplete' => 'current-password'])
        <button class="button">Inloggen <span aria-hidden="true">→</span></button>
    </form>
@endsection
