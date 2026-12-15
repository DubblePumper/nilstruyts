<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\User;
use App\Support\ContactMailStatus;
use App\Support\RasendoMail;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class ContactMailTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const array CONTACT = [
        'name' => 'Josée',
        'email' => 'film+portfolio@example.test',
        'message' => "Eerste regel\r\nTweede regel\n\"Kadrering\" 🎥",
    ];

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.rasendo.socket' => '/fake/contact.sock']);
    }

    public function test_disabled_delivery_and_historical_messages_are_never_sent(): void
    {
        config(['services.rasendo.socket' => null]);
        $client = $this->createMock(RasendoMail::class);
        $client->expects($this->never())->method('send');
        $client->expects($this->never())->method('sendTest');
        $this->instance(RasendoMail::class, $client);
        $this->post('/contact', self::CONTACT + ['mail_id' => (string) Str::uuid(), 'mail_status' => 'pending'])
            ->assertStatus(303)->assertSessionHas('received');
        $stored = ContactMessage::sole();
        $this->assertNull($stored->mail_id);
        $this->assertNull($stored->mail_status);
        $this->artisan('portfolio:deliver-mail --test')->assertFailed();
        config(['services.rasendo.socket' => '/fake/contact.sock']);
        $this->artisan('portfolio:deliver-mail')->assertSuccessful();
        $this->assertNull($stored->refresh()->mail_status);
    }

    public function test_accepted_notification_uses_one_compact_line_and_only_the_fixed_recipient(): void
    {
        $peer = $this->fakeSocket("accepted\n");
        $this->post('/contact', self::CONTACT + [
            'recipient' => 'other@example.test', 'mail_id' => 'supplied', 'mail_status' => 'accepted',
            'preferred_date' => today('Europe/Brussels')->toDateString(),
        ])->assertStatus(303);
        $inquiry = ContactMessage::sole();
        $this->assertTrue(Str::isUuid($inquiry->mail_id, 4));
        $this->assertSame(ContactMailStatus::Pending, $inquiry->mail_status);
        $this->assertSame(0, $inquiry->mail_attempts);
        $this->assertStringNotContainsString(self::CONTACT['email'], $inquiry->getRawOriginal('email'));

        $this->artisan('portfolio:deliver-mail')->assertSuccessful();
        $this->artisan('portfolio:deliver-mail')->assertSuccessful();
        $this->assertSame(ContactMailStatus::Accepted, $inquiry->refresh()->mail_status);
        $this->assertNull($inquiry->mail_due_at);
        $this->assertSame(1, $inquiry->mail_attempts);
        $this->assertSame([
            'id' => $inquiry->mail_id,
            'recipient' => 'nils.truyts@gmail.com',
            'reply_to' => self::CONTACT['email'],
            'name' => self::CONTACT['name'],
            'message' => $inquiry->message,
        ], $this->readRequest($peer));
        $this->actingAs(User::factory()->create(['is_admin' => true]))->get(route('admin.messages.index'))
            ->assertOk()->assertSee('Door Gmail geaccepteerd')->assertDontSee($inquiry->mail_id);
    }

    public function test_an_explicit_retry_preserves_the_original_request_and_waits_until_due(): void
    {
        $this->freezeSecond();
        $peer = $this->fakeSocket("retry\n");
        $this->post('/contact', self::CONTACT)->assertStatus(303);
        $this->artisan('portfolio:deliver-mail')->assertSuccessful();
        $original = $this->readRequest($peer);
        $this->assertSame(ContactMailStatus::Retry, ContactMessage::sole()->mail_status);

        $this->travel(59)->seconds();
        $this->artisan('portfolio:deliver-mail')->assertSuccessful();
        $this->assertSame(1, ContactMessage::sole()->mail_attempts);
        $peer = $this->fakeSocket("accepted\n");
        $this->travel(1)->second();
        $this->artisan('portfolio:deliver-mail')->assertSuccessful();
        $this->assertSame($original, $this->readRequest($peer));
        $this->assertSame(ContactMailStatus::Accepted, ContactMessage::sole()->mail_status);
    }

    public function test_unavailable_socket_retries_with_backoff_and_stops_after_five_attempts(): void
    {
        $this->freezeSecond();
        $client = $this->createPartialMock(RasendoMail::class, ['connect']);
        $client->expects($this->exactly(5))->method('connect')->willReturn(false);
        $this->instance(RasendoMail::class, $client);
        $this->post('/contact', self::CONTACT)->assertStatus(303);
        foreach ([1, 5, 15, 60] as $minutes) {
            $this->artisan('portfolio:deliver-mail')->assertSuccessful();
            $this->assertTrue(ContactMessage::sole()->mail_due_at->equalTo(now()->addMinutes($minutes)));
            $this->travel($minutes)->minutes();
        }
        $this->artisan('portfolio:deliver-mail')->assertSuccessful();
        $this->travel(1)->day();
        $this->artisan('portfolio:deliver-mail')->assertSuccessful();
        $this->assertSame(ContactMailStatus::Failed, ContactMessage::sole()->mail_status);
        $this->assertNull(ContactMessage::sole()->mail_due_at);
    }

    public static function terminalReplies(): array
    {
        return [
            ["failed\n", ContactMailStatus::Failed],
            ["unknown\n", ContactMailStatus::Unknown],
            ['', ContactMailStatus::Unknown],
            ['retry', ContactMailStatus::Unknown],
            ["garbage\n", ContactMailStatus::Unknown],
        ];
    }

    #[DataProvider('terminalReplies')]
    public function test_uncertain_or_failed_deliveries_are_never_retried(string $reply, ContactMailStatus $status): void
    {
        $peer = $this->fakeSocket($reply);
        $this->post('/contact', self::CONTACT)->assertStatus(303);
        Log::spy();
        $this->artisan('portfolio:deliver-mail')->assertSuccessful();
        $this->travel(1)->day();
        $this->artisan('portfolio:deliver-mail')->assertSuccessful();
        $this->assertSame($status, ContactMessage::sole()->mail_status);
        $this->assertNull(ContactMessage::sole()->mail_due_at);
        Log::shouldHaveReceived('warning')->once()->with('Contactmail niet bevestigd.', ['status' => $status->value, 'attempt' => 1]);
        fclose($peer);
    }

    public function test_another_worker_can_claim_a_message_and_a_stale_claim_is_never_replayed(): void
    {
        $this->post('/contact', self::CONTACT)->assertStatus(303);
        $this->post('/contact', self::CONTACT)->assertStatus(303);
        $first = ContactMessage::oldest('id')->firstOrFail();
        $second = ContactMessage::latest('id')->firstOrFail();
        $client = $this->createMock(RasendoMail::class);
        $client->expects($this->once())->method('send')->willReturnCallback(function () use ($first, $second) {
            $this->assertSame(ContactMailStatus::Sending, $first->refresh()->mail_status);
            $second->forceFill(['mail_status' => ContactMailStatus::Sending, 'mail_due_at' => now()->addMinutes(2)])->save();

            return ContactMailStatus::Accepted;
        });
        $this->instance(RasendoMail::class, $client);
        $this->artisan('portfolio:deliver-mail')->assertSuccessful();
        $this->assertSame(ContactMailStatus::Sending, $second->refresh()->mail_status);
        $this->travel(3)->minutes();
        $this->artisan('portfolio:deliver-mail')->assertSuccessful();
        $this->assertSame(ContactMailStatus::Unknown, $second->refresh()->mail_status);
    }

    public function test_only_single_ascii_reply_addresses_are_permitted(): void
    {
        foreach (["x@example.test\r\nBcc: other@example.test", 'x@example.test,y@example.test', '"name"@example.test', 'josé@example.test'] as $address) {
            $this->post('/contact', ['email' => $address] + self::CONTACT)->assertInvalid('email');
        }
        $this->assertDatabaseCount(ContactMessage::class, 0);
    }

    public function test_one_off_check_sends_only_a_test_payload_and_never_queues_a_retry(): void
    {
        $peer = $this->fakeSocket("retry\n");
        $this->artisan('portfolio:deliver-mail --test')->expectsOutput('retry')->assertFailed();
        $payload = $this->readRequest($peer);
        $this->assertTrue(Str::isUuid($payload['id'], 4));
        $this->assertSame(['test' => true, 'id' => $payload['id'], 'recipient' => 'nils.truyts@gmail.com'], $payload);
        $this->assertDatabaseCount(ContactMessage::class, 0);
    }

    public function test_one_off_success_leaves_pending_contact_messages_alone(): void
    {
        $this->post('/contact', self::CONTACT)->assertStatus(303);
        $peer = $this->fakeSocket("accepted\n");
        $this->artisan('portfolio:deliver-mail --test')->expectsOutput('accepted')->assertSuccessful();
        $this->assertTrue($this->readRequest($peer)['test']);
        $this->assertSame(ContactMailStatus::Pending, ContactMessage::sole()->mail_status);
        $this->assertSame(0, ContactMessage::sole()->mail_attempts);
    }

    public function test_each_run_sends_at_most_two_notifications_and_stops_on_a_failed_attempt(): void
    {
        for ($i = 0; $i < 4; $i++) {
            $this->post('/contact', self::CONTACT)->assertStatus(303);
        }
        $client = $this->createMock(RasendoMail::class);
        $client->expects($this->exactly(3))->method('send')
            ->willReturn(ContactMailStatus::Accepted, ContactMailStatus::Accepted, ContactMailStatus::Retry);
        $this->instance(RasendoMail::class, $client);
        $this->artisan('portfolio:deliver-mail')->assertSuccessful();
        $this->assertSame(2, ContactMessage::where('mail_status', ContactMailStatus::Pending)->count());
        $this->artisan('portfolio:deliver-mail')->assertSuccessful();
        $this->assertSame(1, ContactMessage::where('mail_status', ContactMailStatus::Pending)->count());
        $this->assertSame(1, ContactMessage::where('mail_status', ContactMailStatus::Retry)->count());
    }

    public function test_notification_renders_safe_html_and_a_plain_text_alternative(): void
    {
        $mail = $this->renderMail([
            'name' => 'Josée <b>camera</b>',
            'reply_to' => self::CONTACT['email'],
            'message' => "Dienst: Camera & montage\nVoorkeursdatum: 17/04/2027\n\nOpname 🎥 <em>film</em>\r\nTweede regel",
        ]);
        [$headers, $body] = explode("\r\n\r\n", $mail, 2);
        $this->assertContains('To: nils.truyts@gmail.com', explode("\r\n", $headers));
        $this->assertContains('Reply-To: '.self::CONTACT['email'], explode("\r\n", $headers));
        $this->assertSame(1, preg_match('~Content-Type: multipart/alternative;\s*boundary="?([^"\s;]+)~i', $headers, $boundary));
        $this->assertStringEndsWith('--'.$boundary[1].'--', rtrim($body));
        $parts = array_slice(explode('--'.$boundary[1], $body), 1, -1);
        $this->assertCount(2, $parts);
        foreach (['plain', 'html'] as $index => $type) {
            [$meta, $encoded] = explode("\r\n\r\n", trim($parts[$index]), 2);
            $this->assertMatchesRegularExpression('~Content-Type: text/'.$type.';\s*charset="?UTF-8"?~i', $meta);
            $this->assertStringContainsStringIgnoringCase('Content-Transfer-Encoding: base64', $meta);
            $decoded = base64_decode($encoded, true);
            $this->assertIsString($decoded);
            $this->assertStringContainsString('Josée', $decoded);
            $this->assertStringContainsString('🎥', $decoded);
            $this->assertStringContainsString('https://nilstruyts.be/beheer/berichten', $decoded);
            $parts[$index] = $decoded;
        }
        [$plain, $html] = $parts;
        $this->assertStringContainsString('Dienst: Camera & montage', $plain);
        $this->assertStringContainsString('Voorkeursdatum: 17/04/2027', $plain);
        $this->assertStringContainsString('Camera &amp; montage', $html);
        $this->assertStringContainsString('17/04/2027', $html);
        $this->assertStringNotContainsString('Voorkeursdatum:', $html);
        $this->assertStringContainsString('<br>Tweede regel', $html);
        $this->assertStringContainsString('<em>film</em>', $plain);
        $this->assertStringContainsString('mailto:film%2Bportfolio@example.test', $html);
        foreach (['<b>camera</b>', '<em>film</em>'] as $tag) {
            $this->assertStringContainsString(e($tag), $html);
            $this->assertStringNotContainsString($tag, $html);
        }
    }

    public function test_mail_renderer_rejects_another_recipient_and_invalid_reply_addresses(): void
    {
        $request = ['name' => 'Josée', 'message' => 'Film', 'reply_to' => self::CONTACT['email']];
        $this->assertSame('', $this->renderMail(['recipient' => 'other@example.test'] + $request));
        foreach (['ongeldig', "x@example.test\r\nBcc: other@example.test"] as $address) {
            $this->assertSame('', $this->renderMail(['reply_to' => $address] + $request));
        }
    }

    public function test_technical_mail_has_a_test_subject_and_no_visitor_reply_address(): void
    {
        $headers = Str::before($this->renderMail(['test' => true]), "\r\n\r\n");
        $this->assertStringContainsString('Subject: [TEST]', $headers);
        $this->assertStringNotContainsStringIgnoringCase('Reply-To:', $headers);
    }

    private function renderMail(array $request): string
    {
        $script = <<<'JS'
            import { readFileSync } from 'node:fs';
            globalThis.fetch = () => { throw new Error('No network during rendering'); };
            const request = JSON.parse(readFileSync(0, 'utf8'));
            const { buildMail } = await import('./resources/relay/rasendo.mjs');
            process.stdout.write(buildMail(request) ?? '');
            JS;
        $request += ['id' => (string) Str::uuid(), 'recipient' => 'nils.truyts@gmail.com'];
        $process = new Process(['node', '--input-type=module', '--eval', $script], base_path(),
            ['SQLITE_PATH' => ':memory:', 'NODE_OPTIONS' => false], json_encode($request, JSON_THROW_ON_ERROR), 10);

        return $process->mustRun()->getOutput();
    }

    /** @return resource */
    private function fakeSocket(string $response)
    {
        [$socket, $peer] = stream_socket_pair(PHP_OS_FAMILY === 'Windows' ? STREAM_PF_INET : STREAM_PF_UNIX, STREAM_SOCK_STREAM, STREAM_IPPROTO_IP);
        stream_set_timeout($peer, 1);
        fwrite($peer, $response);
        stream_socket_shutdown($peer, STREAM_SHUT_WR);

        $client = $this->createPartialMock(RasendoMail::class, ['connect']);
        $client->expects($this->once())->method('connect')->with('unix:///fake/contact.sock')->willReturn($socket);
        $this->instance(RasendoMail::class, $client);

        return $peer;
    }

    /** @param resource $peer */
    private function readRequest($peer): array
    {
        $line = stream_get_contents($peer);
        $this->assertTrue(feof($peer));
        fclose($peer);
        $this->assertSame(1, substr_count($line, "\n"));
        $this->assertStringEndsWith("\n", $line);

        return json_decode($line, true, flags: JSON_THROW_ON_ERROR);
    }
}
