<section class="shell block-section two-col" id="contact" aria-labelledby="contact-title">
    <div>
        <p class="kicker">Samenwerken</p>
        <h2 id="contact-title">Wat wil je<br>in beeld brengen<span class="period">?</span></h2>
        <address class="contact-details">
            <a href="mailto:{{ $settings->email }}"><x-icon name="mail"/>{{ $settings->email }}</a>
            @if ($settings->phone)
                <a href="tel:{{ preg_replace('/[^+0-9]/', '', $settings->phone) }}"><x-icon name="phone"/>{{ $settings->phone }}</a>
            @endif
        </address>
    </div>
    <form method="post" action="{{ route('contact') }}#contact" class="contact-form">
        @csrf
        @if (session('received'))
            <p class="contact-notice" role="status" tabindex="-1" data-feedback>{{ session('received') }}</p>
        @endif
        @if ($errors->any())
            <p class="contact-notice contact-error" role="alert" tabindex="-1" data-feedback>Controleer je gegevens. {{ $errors->first() }}</p>
        @endif
        <div class="contact-fields">
            <div class="contact-field">
                <label for="name">Naam</label>
                <input class="contact-input" id="name" name="name" autocomplete="name" maxlength="200" required
                       placeholder="Je naam" value="{{ is_string(old('name')) ? old('name') : '' }}"
                       @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                @error('name') <p class="contact-error" id="name-error">{{ $message }}</p> @enderror
            </div>
            <div class="contact-field">
                <label for="email">E-mailadres</label>
                <input class="contact-input" id="email" name="email" autocomplete="email" type="email" maxlength="254" required
                       placeholder="naam@voorbeeld.be" value="{{ is_string(old('email')) ? old('email') : '' }}"
                       @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                @error('email') <p class="contact-error" id="email-error">{{ $message }}</p> @enderror
            </div>
            @if ($services->isNotEmpty())
                <div class="contact-field">
                    <label id="service-label" for="service_id">Dienst <span>optioneel</span></label>
                    <div class="contact-select">
                        <select id="service_id" class="contact-input" name="service_id"
                                @error('service_id') aria-invalid="true" aria-describedby="service-error" @enderror>
                            <option value="">Nog te bespreken</option>
                            @foreach ($services as $service)
                                <option value="{{ $service->id }}" @selected(old('service_id') === (string) $service->id || old('service_id') === $service->id)>{{ $service->title }}</option>
                            @endforeach
                        </select>
                        <button class="contact-input contact-trigger" type="button" id="service-trigger" role="combobox"
                                aria-controls="service-options" aria-labelledby="service-label" aria-expanded="false" hidden>
                            <span></span>
                            <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path d="m6 9 6 6 6-6"/>
                            </svg>
                        </button>
                        <ul id="service-options" class="contact-options" role="listbox" aria-labelledby="service-label" hidden></ul>
                    </div>
                    @error('service_id') <p class="contact-error" id="service-error">{{ $message }}</p> @enderror
                </div>
            @endif
            <div class="contact-field">
                <label id="date-label" for="preferred_date">Voorkeursdatum <span>optioneel</span></label>
                <input class="contact-input" id="preferred_date" name="preferred_date" type="date" min="{{ today('Europe/Brussels')->toDateString() }}"
                       value="{{ ! $errors->has('preferred_date') && is_string(old('preferred_date')) ? old('preferred_date') : '' }}"
                       @error('preferred_date') aria-invalid="true" aria-describedby="date-error date-hint" @else aria-describedby="date-hint" @enderror>
                <button class="contact-input contact-trigger" type="button" id="date-trigger" aria-haspopup="dialog"
                        aria-controls="contact-calendar" aria-labelledby="date-label date-value" hidden>
                    <span id="date-value">Kies een datum</span>
                    <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" aria-hidden="true">
                        <rect x="3" y="5" width="18" height="16" rx="3"/>
                        <path d="M7.5 3v4m9-4v4M3 10h18m-13 5h2"/>
                    </svg>
                </button>
                @error('preferred_date') <p class="contact-error" id="date-error">{{ $message }}</p> @enderror
            </div>
        </div>
        <p class="contact-hint" id="date-hint">Ik bevestig mijn beschikbaarheid via e-mail. Je legt hiermee nog geen datum vast.</p>
        <div class="contact-field">
            <label for="message">Vertel me over je project</label>
            <textarea class="contact-input" id="message" name="message" rows="4" required maxlength="5000"
                      placeholder="Wat heb je in gedachten? Waar wil je filmen of fotograferen?"
                      @error('message') aria-invalid="true" aria-describedby="message-error" @enderror>{{ is_string(old('message')) ? old('message') : '' }}</textarea>
            @error('message') <p class="contact-error" id="message-error">{{ $message }}</p> @enderror
        </div>
        <label hidden>Website (laat leeg)<input type="text" name="website" tabindex="-1" autocomplete="off"></label>
        <p class="contact-hint">Ik gebruik je gegevens om je aanvraag te behandelen. <a href="{{ route('privacy') }}">Privacy</a></p>
        <button class="pill" type="submit">Verstuur bericht <x-icon name="external"/></button>
    </form>
    <dialog id="contact-calendar" class="contact-calendar" aria-labelledby="calendar-title" aria-describedby="calendar-help" hidden>
        <div class="contact-calendar-head">
            <h3 id="calendar-title">Voorkeursdatum</h3>
            <button type="button" data-close-date aria-label="Kalender sluiten"><x-icon name="plus" class="rotate-45"/></button>
        </div>
        <div class="contact-month">
            <button type="button" data-month="-1" aria-label="Vorige maand"><x-icon name="arrow" class="rotate-180"/></button>
            <p id="calendar-month" aria-live="polite" aria-atomic="true"></p>
            <button type="button" data-month="1" aria-label="Volgende maand"><x-icon name="arrow"/></button>
        </div>
        <p class="sr-only" id="calendar-help">Gebruik de pijltjestoetsen om een dag te kiezen, Page Up en Page Down om van maand te wisselen en Enter om te bevestigen.</p>
        <table role="grid" aria-labelledby="calendar-month">
            <thead>
                <tr>
                    <th scope="col" abbr="maandag">Ma</th>
                    <th scope="col" abbr="dinsdag">Di</th>
                    <th scope="col" abbr="woensdag">Wo</th>
                    <th scope="col" abbr="donderdag">Do</th>
                    <th scope="col" abbr="vrijdag">Vr</th>
                    <th scope="col" abbr="zaterdag">Za</th>
                    <th scope="col" abbr="zondag">Zo</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
        <div class="contact-calendar-actions">
            <button type="button" data-clear-date>Wis datum</button>
            <button type="button" data-today>Vandaag</button>
        </div>
    </dialog>
</section>
