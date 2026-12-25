<?php

namespace Tests\Feature;

use App\Enums\FriendshipStatus;
use App\Models\Friendship;
use App\Models\User;
use App\Notifications\FriendRequestNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class FriendsTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_can_search_send_and_accept_friend_requests(): void
    {
        Notification::fake();

        $alex = User::factory()->create(['name' => 'Alex', 'username' => 'alex_dev']);
        $ben = User::factory()->create(['name' => 'Ben', 'username' => 'ben_design']);

        Livewire::actingAs($alex)
            ->test('pages::friends')
            ->set('search', 'ben_design')
            ->assertSee('Ben')
            ->call('sendRequest', $ben->id);

        $friendship = Friendship::query()->firstOrFail();
        $this->assertSame($alex->id, $friendship->requester_id);
        $this->assertSame($ben->id, $friendship->addressee_id);
        $this->assertSame(FriendshipStatus::Pending, $friendship->status);

        Notification::assertSentTo($ben, FriendRequestNotification::class);

        Livewire::actingAs($ben)
            ->test('pages::friends')
            ->call('acceptRequest', $friendship->id);

        $this->assertTrue($alex->isFriendsWith($ben));
        $this->assertTrue($ben->isFriendsWith($alex));
        Notification::assertSentTo($alex, FriendRequestNotification::class);
    }

    public function test_users_can_decline_friend_requests(): void
    {
        $alex = User::factory()->create();
        $ben = User::factory()->create();

        $friendship = Friendship::create([
            'requester_id' => $alex->id,
            'addressee_id' => $ben->id,
            'status' => FriendshipStatus::Pending,
        ]);

        Livewire::actingAs($ben)
            ->test('pages::friends')
            ->call('declineRequest', $friendship->id);

        $this->assertSame(FriendshipStatus::Declined, $friendship->fresh()->status);
        $this->assertFalse($alex->isFriendsWith($ben));
    }

    public function test_reverse_friend_request_auto_accepts_without_duplicate_rows(): void
    {
        Notification::fake();

        $alex = User::factory()->create();
        $ben = User::factory()->create();

        Friendship::create([
            'requester_id' => $alex->id,
            'addressee_id' => $ben->id,
            'status' => FriendshipStatus::Pending,
        ]);

        Livewire::actingAs($ben)
            ->test('pages::friends')
            ->call('sendRequest', $alex->id);

        $this->assertDatabaseCount('friendships', 1);
        $this->assertTrue($alex->isFriendsWith($ben));
        Notification::assertSentTo($alex, FriendRequestNotification::class);
    }

    public function test_people_search_hides_emails_and_only_matches_email_exactly(): void
    {
        $alex = User::factory()->create(['username' => 'alex_dev']);
        User::factory()->create([
            'name' => 'Secret Person',
            'username' => 'secret_user',
            'email' => 'hidden@gmail.com',
        ]);

        // Partial email substring should not match or expose email
        Livewire::actingAs($alex)
            ->test('pages::friends')
            ->set('search', 'gmail')
            ->assertDontSee('Secret Person')
            ->assertDontSee('hidden@gmail.com');

        // Exact email finds the user but still does not render their email
        Livewire::actingAs($alex)
            ->test('pages::friends')
            ->set('search', 'hidden@gmail.com')
            ->assertSee('Secret Person')
            ->assertSee('@secret_user')
            ->assertDontSee('hidden@gmail.com');
    }
}
