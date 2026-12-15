<section class="shell block-section two-col" id="contact" aria-labelledby="contact-title">
    <div>
        <p class="kicker">04 / Contact</p>
        <h2 id="contact-title">Samenwerken.</h2>
        <p class="contact-intro">Wat wil je laten filmen, waar en wanneer? Heb je al beelden? Vertel me dan wat je ermee wil maken.</p>
        <address class="contact-details">
            <a href="mailto:{{ $settings->email }}">
                <x-icon name="mail"/>
                <span><span>E-mail</span>{{ $settings->email }}</span>
                <x-icon name="external"/>
            </a>
            @if ($settings->phone)
                <a href="tel:{{ preg_replace('/[^+0-9]/', '', $settings->phone) }}">
                    <x-icon name="phone"/>
                    <span><span>Telefoon</span>{{ $settings->phone }}</span>
                    <x-icon name="external"/>
                </a>
            @endif
        </address>
        <x-social-links :profiles="$profiles"/>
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
                <div class="contact-control">
                    <input class="contact-input" id="name" name="name" autocomplete="name" maxlength="200" required
                           value="{{ is_string(old('name')) ? old('name') : '' }}"
                           @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                </div>
                @error('name') <p class="contact-error" id="name-error">{{ $message }}</p> @enderror
            </div>
            <div class="contact-field">
                <label for="email">E-mail</label>
                <div class="contact-control">
                    <input class="contact-input" id="email" name="email" autocomplete="email" type="email" maxlength="254" required
                           value="{{ is_string(old('email')) ? old('email') : '' }}"
                           @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                </div>
                @error('email') <p class="contact-error" id="email-error">{{ $message }}</p> @enderror
            </div>
        </div>
        <div class="contact-fields">
            @if ($services->isNotEmpty())
                <div class="contact-field">
                    <label id="service-label" for="service_id">Dienst <span>optioneel</span></label>
                    <div class="contact-control contact-select">
                        <select id="service_id" class="contact-input" name="service_id"
                                @error('service_id') aria-invalid="true" aria-describedby="service-error" @enderror>
                            <option value="">Nog te bespreken</option>
                            @foreach ($services as $service)
                                <option value="{{ $service->id }}" @selected(old('service_id') === (string) $service->id || old('service_id') === $service->id)>{{ $service->title }}</option>
                            @endforeach
                        </select>
                        <template id="service-icons">
                            <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" aria-hidden="true">
                                <path d="M5 4h14a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2h-8l-6 4v-4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2Z"/>
                                <path d="M7 9h10M7 13h7"/>
                            </svg>
                            @foreach ($services as $service)
                                <x-icon :name="['Camerawerk' => 'camera', 'Videomontage' => 'cut', 'Liveproductie' => 'live'][$service->title] ?? 'film'"/>
                            @endforeach
                        </template>
                        <button class="contact-input contact-trigger" type="button" id="service-trigger" role="combobox"
                                aria-controls="service-options" aria-labelledby="service-label" aria-expanded="false" hidden>
                            <span></span>
                        </button>
                        <ul id="service-options" class="contact-options" role="listbox" aria-labelledby="service-label" hidden></ul>
                    </div>
                    @error('service_id') <p class="contact-error" id="service-error">{{ $message }}</p> @enderror
                </div>
            @endif
            <div class="contact-field">
                <label id="date-label" for="preferred_date">Voorkeursdatum <span>optioneel</span></label>
                <div class="contact-control">
                    <input class="contact-input" id="preferred_date" name="preferred_date" type="date" min="{{ today('Europe/Brussels')->toDateString() }}"
                           value="{{ ! $errors->has('preferred_date') && is_string(old('preferred_date')) ? old('preferred_date') : '' }}"
                           @error('preferred_date') aria-invalid="true" aria-describedby="date-error date-hint" @else aria-describedby="date-hint" @enderror>
                    <button class="contact-input contact-trigger" type="button" id="date-trigger" aria-haspopup="dialog"
                            aria-controls="contact-calendar" aria-labelledby="date-label date-value" hidden>
                        <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" aria-hidden="true">
                            <rect x="3" y="5" width="18" height="16" rx="3"/>
                            <path d="M7.5 3v4m9-4v4M3 10h18m-13 5h2"/>
                        </svg>
                        <span id="date-value">Kies een datum</span>
                    </button>
                </div>
                @error('preferred_date') <p class="contact-error" id="date-error">{{ $message }}</p> @enderror
            </div>
        </div>
        <p class="contact-hint" id="date-hint">Nog geen datum? Laat het veld gerust leeg. Een opnamedatum ligt pas vast na mijn bevestiging.</p>
        <div class="contact-field">
            <div class="contact-message-label">
                <label for="message">Bericht</label>
                <span id="message-count" class="contact-count" hidden>
                    <progress aria-hidden="true"></progress>
                    <span data-count aria-hidden="true"></span>
                    <span class="sr-only" data-count-description></span>
                </span>
            </div>
            <div class="contact-control">
                <textarea class="contact-input" id="message" name="message" rows="4" required maxlength="5000"
                          @error('message') aria-invalid="true" aria-describedby="message-error" @enderror>{{ is_string(old('message')) ? old('message') : '' }}</textarea>
            </div>
            <span class="sr-only" role="status" data-count-status></span>
            @error('message') <p class="contact-error" id="message-error">{{ $message }}</p> @enderror
        </div>
        <label hidden>Website (laat leeg)<input type="text" name="website" tabindex="-1" autocomplete="off"></label>
        <button class="pill" type="submit">Verstuur bericht <x-icon name="arrow"/></button>
        <p class="contact-hint">Ik gebruik je gegevens om je aanvraag te behandelen. <a href="{{ route('privacy') }}">Privacy</a></p>
    </form>
    <dialog id="contact-calendar" class="contact-calendar" aria-labelledby="calendar-title" aria-describedby="calendar-help" hidden>
        <div class="contact-calendar-head">
            <h3 id="calendar-title">Voorkeursdatum</h3>
            <button type="button" data-close-date aria-label="Kalender sluiten"><x-icon name="close"/></button>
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
