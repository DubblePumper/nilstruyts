<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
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
        $this->post('/contact', self::MESSAGE)->assertTooManyRequests()->assertSee('Probeer het over enkele minuten opnieuw.');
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
