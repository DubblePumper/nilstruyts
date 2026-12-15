<section class="shell block-section two-col" id="contact">
    <div>
        <p class="kicker">Samenwerken</p>
        <h2>Wat wil je<br>in beeld brengen<span class="period">?</span></h2>
        <address class="contact-details">
            <a href="mailto:{{ $settings->email }}"><x-icon name="mail"/>{{ $settings->email }}</a>
            @if($settings->phone)
                <a href="tel:{{ preg_replace('/[^+0-9]/', '', $settings->phone) }}"><x-icon name="phone"/>{{ $settings->phone }}</a>
            @endif
        </address>
    </div>
    <form method="post" action="{{ route('contact') }}#contact" class="contact-form">
        @csrf
        @if (session('received'))
            <p class="success" role="status" tabindex="-1" data-feedback>{{ session('received') }}</p>
        @endif
        @if ($errors->any())
            <p class="error" role="alert" tabindex="-1" data-feedback>Controleer je gegevens. {{ $errors->first() }}</p>
        @endif
        <label for="name">Naam</label>
        <input id="name" name="name" autocomplete="name" maxlength="200" value="{{ is_string(old('name')) ? old('name') : '' }}" required
               @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
        @error('name') <p class="error" id="name-error">{{ $message }}</p> @enderror
        <label for="email">E-mailadres</label>
        <input id="email" name="email" autocomplete="email" type="email" maxlength="254" value="{{ is_string(old('email')) ? old('email') : '' }}" required
               @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
        @error('email') <p class="error" id="email-error">{{ $message }}</p> @enderror
        <label for="message">Vertel me over je project</label>
        <textarea id="message" name="message" rows="4" required maxlength="5000"
                  @error('message') aria-invalid="true" aria-describedby="message-error" @enderror>{{ is_string(old('message')) ? old('message') : '' }}</textarea>
        @error('message') <p class="error" id="message-error">{{ $message }}</p> @enderror
        <label hidden>Website (laat leeg)<input type="text" name="website" tabindex="-1" autocomplete="off"></label>
        <p class="muted text-sm">Ik gebruik je gegevens om je aanvraag te behandelen. <a class="text-link" href="{{ route('privacy') }}">Privacy</a></p>
        <button class="pill" type="submit">Verstuur bericht <x-icon name="external"/></button>
    </form>
</section>
