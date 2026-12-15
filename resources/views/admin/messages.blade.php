@extends('admin.layout', ['title' => 'Berichten'])

@section('content')
    <div class="grid gap-5">
        @forelse($messages as $inquiry)
            <article class="panel">
                <time class="meta" datetime="{{ $inquiry->created_at->toAtomString() }}">{{ $inquiry->created_at->tz('Europe/Brussels')->format('d/m/Y · H:i') }}</time>
                <h2>{{ $inquiry->name }}</h2>
                <a class="link" href="mailto:{{ str_replace('%40', '@', rawurlencode($inquiry->email)) }}">{{ $inquiry->email }}</a>
                <p class="meta">E-mail · {{ $inquiry->mail_status?->label() ?? 'Alleen in beheer bewaard' }}</p>
                <p class="mt-5 whitespace-pre-wrap">{{ $inquiry->message }}</p>
                @include('admin.partials.delete', ['item' => 'Bericht', 'action' => route('admin.messages.destroy', $inquiry)])
            </article>
        @empty
            <p class="panel">Nog geen berichten. Nieuwe aanvragen via het contactformulier verschijnen hier.</p>
        @endforelse
    </div>
    @include('admin.partials.pages', ['items' => $messages])
@endsection
