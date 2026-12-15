<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\Project;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_private_pages_and_modifications_require_an_administrator(): void
    {
        $message = ContactMessage::factory()->create();
        $project = Project::factory()->create();
        $service = Service::factory()->create();

        $this->get(route('login'))->assertOk()->assertSee('current-password');
        $this->get(route('admin.index'))->assertRedirectToRoute('login');
        $this->post(route('admin.projects.store'))->assertRedirectToRoute('login');

        $member = User::factory()->create();
        $member->fill(['is_admin' => true]);
        $this->assertFalse($member->is_admin);
        $this->actingAs($member);

        $this->get(route('admin.index'))->assertForbidden();
        $this->get(route('admin.messages.index'))->assertForbidden()->assertDontSee($message->message);
        $this->delete(route('admin.projects.destroy', $project))->assertForbidden();
        $this->delete(route('admin.messages.destroy', $message))->assertForbidden();
        $this->delete(route('admin.services.destroy', $service))->assertForbidden();
        $this->put(route('admin.settings.update'))->assertForbidden();

        $this->assertModelExists($message);
        $this->assertModelExists($service);
        $this->assertModelExists($project);
    }

    public function test_console_setup_login_logout_and_reset(): void
    {
        $password = Str::password(24);
        $email = 'owner@example.test';
        $this->artisan('portfolio:admin')->expectsQuestion('E-mailadres', $email)
            ->expectsQuestion('Wachtwoord', $password)
            ->expectsQuestion('Herhaal het wachtwoord', $password)
            ->assertSuccessful();

        $admin = User::query()->sole();
        $this->assertTrue($admin->is_admin);
        $this->assertTrue(Hash::check($password, $admin->password));

        $this->post(route('admin.login'), ['email' => strtoupper($email), 'password' => $password])->assertRedirectToRoute('admin.index');
        $this->assertAuthenticatedAs($admin);
        $this->get(route('admin.index'))->assertOk();
        $this->post(route('admin.logout'))->assertRedirectToRoute('login');
        $this->assertGuest();

        $this->artisan('portfolio:admin')->expectsQuestion('E-mailadres', $email)->assertFailed();
        $newPassword = Str::password(24);
        $this->artisan('portfolio:admin --reset')->expectsQuestion('E-mailadres', $email)
            ->expectsQuestion('Wachtwoord', $newPassword)
            ->expectsQuestion('Herhaal het wachtwoord', $newPassword)
            ->assertSuccessful();
        $this->assertTrue(Hash::check($newPassword, $admin->refresh()->password));
        $this->post(route('admin.login'), compact('email', 'password'))->assertInvalid('email');
        $this->assertGuest();
    }

    public function test_admin_setup_rejects_short_or_inconsistent_passwords_and_cannot_promote_members(): void
    {
        $email = 'owner@example.test';
        $this->artisan('portfolio:admin')->expectsQuestion('E-mailadres', $email)
            ->expectsQuestion('Wachtwoord', Str::password(8))
            ->assertFailed();
        $this->artisan('portfolio:admin')->expectsQuestion('E-mailadres', $email)
            ->expectsQuestion('Wachtwoord', Str::password(24))
            ->expectsQuestion('Herhaal het wachtwoord', Str::password(24))
            ->assertFailed();

        $this->assertDatabaseCount(User::class, 0);
        $member = User::factory()->create();
        $this->artisan('portfolio:admin --reset')->expectsQuestion('E-mailadres', $member->email)->assertFailed();
        $this->assertFalse($member->refresh()->is_admin);
    }

    public function test_member_login_is_rejected_passwords_are_not_flashed_and_attempts_are_limited(): void
    {
        $password = Str::password(24);
        $member = User::factory()->create(['password' => $password]);
        $data = ['email' => $member->email, 'password' => $password];
        for ($i = 0; $i < 6; $i++) {
            $this->from(route('login'))->post(route('admin.login'), $data)
                ->assertInvalid('email')->assertSessionMissing('_old_input.password');
        }
        $this->post(route('admin.login'), $data)->assertTooManyRequests();
        $this->assertGuest();
    }
}
