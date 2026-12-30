<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\Service;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ContactTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const array MESSAGE = ['name' => 'Bezoeker', 'email' => 'film@example.test', 'message' => 'Vraag over de opname van een film.'];

    public function test_message_is_private_and_user_sees_confirmation(): void
    {
        $this->post(route('contact'), self::MESSAGE + ['id' => 999])
            ->assertStatus(303)->assertRedirect(route('home').'#contact')->assertSessionHas('received');
        $message = ContactMessage::sole();
        $this->assertNotSame(999, $message->id);
        $this->assertSame(self::MESSAGE['message'], $message->message);
        $this->get(route('home'))->assertSee('Je bericht is ontvangen')->assertDontSee($message->email)->assertDontSee($message->message);
        $this->get(route('admin.messages.index'))->assertRedirectToRoute('login');
    }

    public function test_optional_preferences_are_part_of_the_encrypted_message(): void
    {
        $this->travelTo(Carbon::parse('2030-07-14 22:30:00', 'UTC'));
        $service = Service::factory()->create(['title' => 'Documentaire & reportage']);
        $this->get(route('home'))->assertOk()
            ->assertSee('<select id="service_id"', false)
            ->assertSee('Documentaire &amp; reportage</option>', false)
            ->assertSee('type="date" min="2030-07-15"', false);

        $this->post(route('contact'), self::MESSAGE + [
            'service_id' => (string) $service->id,
            'preferred_date' => '2030-07-15',
            'service_title' => 'Vervalste titel',
        ])->assertStatus(303)->assertSessionHas('received');

        $message = ContactMessage::sole();
        $this->assertSame("Dienst: Documentaire & reportage\nVoorkeursdatum: 15/07/2030\n\n".self::MESSAGE['message'], $message->message);
        $this->assertStringNotContainsString('Documentaire', $message->getRawOriginal('message'));
        $this->assertStringNotContainsString('15/07/2030', $message->getRawOriginal('message'));
    }

    public function test_contact_form_accepts_a_date_without_services_and_preserves_valid_choices_on_errors(): void
    {
        $this->travelTo(Carbon::parse('2032-01-05', 'UTC'));
        $this->get(route('home'))->assertDontSee('name="service_id"', false);
        $this->post(route('contact'), self::MESSAGE + ['preferred_date' => '2032-02-29'])->assertSessionHas('received');
        $this->assertSame("Voorkeursdatum: 29/02/2032\n\n".self::MESSAGE['message'], ContactMessage::sole()->message);

        $service = Service::factory()->create();
        $response = $this->post(route('contact'), [
            'email' => 'ongeldig',
            'service_id' => (string) $service->id,
            'preferred_date' => '2032-03-01',
        ] + self::MESSAGE)->assertInvalid('email');
        $cookie = config('session.cookie');
        $this->withCookie($cookie, $response->getCookie($cookie)->getValue());
        $this->get(route('home'))->assertOk()->assertSee('value="'.$service->id.'" selected', false)
            ->assertSee('value="2032-03-01"', false);
    }

    public function test_unavailable_services_and_dates_before_today_in_brussels_are_rejected(): void
    {
        $this->travelTo(Carbon::parse('2030-07-14 22:30:00', 'UTC'));
        $this->post(route('contact'), self::MESSAGE + ['service_id' => '99', 'preferred_date' => '2030-07-14'])
            ->assertInvalid(['service_id', 'preferred_date' => 'Kies vandaag of een latere datum.']);
        $this->post(route('contact'), self::MESSAGE + ['preferred_date' => '2031-02-29'])
            ->assertInvalid(['preferred_date' => 'Kies een geldige voorkeursdatum.']);
        $this->post(route('contact'), self::MESSAGE + ['service_id' => ['1'], 'preferred_date' => ['2030-07-15']])
            ->assertInvalid(['service_id', 'preferred_date']);
        $this->get(route('home'))->assertOk();
        $this->assertDatabaseCount(ContactMessage::class, 0);
    }

    public function test_invalid_input_is_recoverable_and_spam_is_not_saved(): void
    {
        $response = $this->post('/contact', ['name' => 'Nina', 'email' => 'invalid', 'message' => ''])
            ->assertRedirect(route('home').'#contact')->assertInvalid(['email', 'message']);
        $cookie = config('session.cookie');
        $this->withCookie($cookie, $response->getCookie($cookie)->getValue());
        $this->get('/')->assertSee('Vul een geldig e-mailadres in.')->assertSee('value="Nina"', false)
            ->assertSee('aria-describedby="email-error"', false);
        $this->post('/contact', self::MESSAGE + ['website' => 'spam'])->assertInvalid('website');
        $this->post('/contact', ['message' => str_repeat('a', 5001), 'name' => ['list']] + self::MESSAGE)
            ->assertInvalid(['message', 'name']);
        $this->get('/')->assertOk();
        $this->assertDatabaseCount(ContactMessage::class, 0);
    }

    public function test_rate_limit_and_maximum_length(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/contact', ['message' => str_repeat('a', 5000)] + self::MESSAGE)->assertSessionHas('received');
        }
        $this->post('/contact', self::MESSAGE)->assertTooManyRequests()->assertSeeText('Probeer het over enkele minuten opnieuw.');
        $this->assertDatabaseCount(ContactMessage::class, 5);
    }

    public function test_only_messages_older_than_a_year_expire(): void
    {
        $this->freezeTime();
        $old = ContactMessage::factory()->create(['created_at' => now()->subYearNoOverflow()->subSecond()]);
        $recent = ContactMessage::factory()->create(['created_at' => now()->subYearNoOverflow()]);
        $this->artisan('model:prune', ['--model' => [ContactMessage::class]])->assertSuccessful();
        $this->assertModelMissing($old);
        $this->assertModelExists($recent);
    }
}
