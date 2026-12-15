<fieldset class="grade" hidden>
    <legend>Probeer de kleurcorrectie</legend>
    <div class="compare">
        <x-picture src="/images/film.webp" sizes="(max-width: 800px) 92vw, 40vw" class="raw"/>
        <x-picture src="/images/film.webp" sizes="(max-width: 800px) 92vw, 40vw" class="graded"/>
        <span class="comparison-bar"><x-icon name="compare"/></span>
        <span class="compare-label before">Vóór</span>
        <span class="compare-label after">Na</span>
        <input type="range" aria-label="Verschuif de grens tussen vóór en na" min="0" max="100" value="44">
    </div>
    <div class="grades">
        <button type="button" data-grade="cinema" aria-pressed="true">Filmisch</button>
        <button type="button" data-grade="cool" aria-pressed="false">Koel</button>
        <button type="button" data-grade="mono" aria-pressed="false">Zwart-wit</button>
    </div>
</fieldset>
