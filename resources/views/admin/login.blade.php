@extends('admin.layout', ['title' => 'Inloggen'])

@section('content')
    <div class="backdrop" aria-hidden="true">
        <img src="/images/golden-hour.webp" srcset="/images/golden-hour-960.webp 960w, /images/golden-hour.webp 1923w"
             sizes="100vw" width="1923" height="818" alt="">
    </div>
    <form method="post" action="{{ route('admin.login') }}" class="grid gap-6">
        @csrf
        @include('admin.partials.field', ['name' => 'email', 'label' => 'E-mailadres', 'type' => 'email', 'limit' => 254, 'autocomplete' => 'username'])
        @include('admin.partials.field', ['name' => 'password', 'label' => 'Wachtwoord', 'type' => 'password', 'limit' => 72, 'autocomplete' => 'current-password'])
        <button class="button justify-between mt-2">Inloggen <x-icon name="arrow"/></button>
    </form>
@endsection
