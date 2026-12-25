<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Livewire\Livewire;
use Mockery;
use Tests\TestCase;

class GoogleAuthTest extends TestCase
{
    use RefreshDatabase;

    private function mockGoogleUser(
        string $id,
        string $name,
        string $email,
        ?string $avatar = null,
        bool $emailVerified = true,
    ): void {
        $socialiteUser = new SocialiteUser;
        $socialiteUser->setRaw(['email_verified' => $emailVerified]);
        $socialiteUser->map([
            'id' => $id,
            'name' => $name,
            'email' => $email,
            'avatar' => $avatar,
        ]);

        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->once()->andReturn($socialiteUser);

        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);
    }

    public function test_new_google_user_is_created_and_prompted_for_username(): void
    {
        $this->mockGoogleUser('google-123', 'Alex Rivera', 'alex@example.com', 'https://example.com/alex.jpg');

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('complete-profile'));

        $user = User::query()->where('email', 'alex@example.com')->firstOrFail();
        $this->assertSame('Alex Rivera', $user->name);
        $this->assertSame('google-123', $user->google_id);
        $this->assertSame('https://example.com/alex.jpg', $user->avatar);
        $this->assertNull($user->username);
        $this->assertNotNull($user->email_verified_at);

        // Cannot access dashboard before setting username
        $this->get(route('dashboard'))->assertRedirect(route('complete-profile'));

        Livewire::actingAs($user)
            ->test('pages::auth.complete-profile')
            ->set('username', 'alex_dev')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('dashboard'));

        $this->assertSame('alex_dev', $user->fresh()->username);
        $this->get(route('dashboard'))->assertOk();
    }

    public function test_existing_user_with_matching_verified_email_is_linked_to_google(): void
    {
        $existing = User::factory()->create([
            'email' => 'ben@example.com',
            'username' => 'ben_design',
            'google_id' => null,
        ]);

        $this->mockGoogleUser('google-999', 'Ben Designer', 'ben@example.com', 'https://example.com/ben.jpg');

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($existing);
        $this->assertSame('google-999', $existing->fresh()->google_id);
        $this->assertSame('https://example.com/ben.jpg', $existing->fresh()->avatar);
    }

    public function test_unverified_google_email_is_rejected_and_cannot_link_existing_account(): void
    {
        $existing = User::factory()->create([
            'email' => 'victim@example.com',
            'google_id' => null,
        ]);

        $this->mockGoogleUser('google-evil', 'Attacker', 'victim@example.com', emailVerified: false);

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertNull($existing->fresh()->google_id);
    }

    public function test_google_login_cannot_overwrite_a_different_linked_google_id(): void
    {
        $existing = User::factory()->create([
            'email' => 'ben@example.com',
            'google_id' => 'google-original',
        ]);

        $this->mockGoogleUser('google-other', 'Other', 'ben@example.com');

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertSame('google-original', $existing->fresh()->google_id);
    }

    public function test_google_only_user_can_open_security_settings_and_set_initial_password(): void
    {
        $user = User::factory()->create([
            'password' => null,
            'google_id' => 'google-only-1',
        ]);

        $this->actingAs($user)->get(route('security.edit'))->assertOk();

        Livewire::actingAs($user)
            ->test('pages::settings.security')
            ->set('password', 'new-secure-password')
            ->set('password_confirmation', 'new-secure-password')
            ->call('updatePassword')
            ->assertHasNoErrors();

        $this->assertNotNull($user->fresh()->password);
    }

    public function test_google_only_user_can_delete_account_by_confirming_email(): void
    {
        $user = User::factory()->create([
            'email' => 'oauthonly@example.com',
            'password' => null,
            'google_id' => 'google-only-2',
        ]);

        Livewire::actingAs($user)
            ->test('pages::settings.delete-user-modal')
            ->set('confirmEmail', 'wrong@example.com')
            ->call('deleteUser')
            ->assertHasErrors(['confirmEmail']);

        $this->assertNotNull($user->fresh());

        Livewire::actingAs($user)
            ->test('pages::settings.delete-user-modal')
            ->set('confirmEmail', 'oauthonly@example.com')
            ->call('deleteUser')
            ->assertHasNoErrors()
            ->assertRedirect('/');

        $this->assertNull($user->fresh());
    }
}
