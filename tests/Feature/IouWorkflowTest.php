<?php

namespace Tests\Feature;

use App\Enums\FriendshipStatus;
use App\Enums\IouStatus;
use App\Models\Friendship;
use App\Models\Iou;
use App\Models\User;
use App\Notifications\IouNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class IouWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function makeFriends(User $a, User $b): void
    {
        Friendship::create([
            'requester_id' => $a->id,
            'addressee_id' => $b->id,
            'status' => FriendshipStatus::Accepted,
        ]);
    }

    public function test_cannot_create_iou_with_non_friend(): void
    {
        $alex = User::factory()->create();
        $stranger = User::factory()->create();

        Livewire::actingAs($alex)
            ->test('pages::dashboard')
            ->set('lenderId', (string) $stranger->id)
            ->set('amount', '20.00')
            ->set('description', 'Lunch')
            ->set('dueDate', today()->addDays(5)->toDateString())
            ->call('createIou')
            ->assertHasErrors(['lenderId']);

        $this->assertDatabaseCount('ious', 0);
    }

    public function test_full_iou_lifecycle_create_approve_mark_paid_confirm_and_history(): void
    {
        Notification::fake();

        $alex = User::factory()->create(['name' => 'Alex']);
        $ben = User::factory()->create(['name' => 'Ben']);
        $this->makeFriends($alex, $ben);

        // 1. Borrower creates IOU
        Livewire::actingAs($alex)
            ->test('pages::dashboard')
            ->set('lenderId', (string) $ben->id)
            ->set('amount', '24.50')
            ->set('currency', 'USD')
            ->set('description', 'Lunch tacos')
            ->set('dueDate', today()->addDays(5)->toDateString())
            ->call('createIou')
            ->assertHasNoErrors();

        $iou = Iou::query()->firstOrFail();
        $this->assertSame(2450, $iou->amount_cents);
        $this->assertSame(IouStatus::PendingApproval, $iou->status);
        Notification::assertSentTo($ben, IouNotification::class, fn ($n) => $n->event === 'requested');

        // 2. Lender approves IOU
        Livewire::actingAs($ben)
            ->test('pages::dashboard')
            ->call('approveIou', $iou->id);

        $this->assertSame(IouStatus::Active, $iou->fresh()->status);
        Notification::assertSentTo($alex, IouNotification::class, fn ($n) => $n->event === 'approved');

        // 3. Borrower marks IOU as paid
        Livewire::actingAs($alex)
            ->test('pages::dashboard')
            ->call('markAsPaid', $iou->id);

        $this->assertSame(IouStatus::PendingConfirmation, $iou->fresh()->status);
        Notification::assertSentTo($ben, IouNotification::class, fn ($n) => $n->event === 'paid');

        // 4. Lender confirms payment -> Closed
        Livewire::actingAs($ben)
            ->test('pages::dashboard')
            ->call('confirmPayment', $iou->id);

        $this->assertSame(IouStatus::Closed, $iou->fresh()->status);
        $this->assertNotNull($iou->fresh()->closed_at);
        Notification::assertSentTo($alex, IouNotification::class, fn ($n) => $n->event === 'closed');

        // 5. Appears in History for both users
        $this->actingAs($alex)->get(route('history'))->assertOk()->assertSee('Lunch tacos')->assertSee('$24.50');
        $this->actingAs($ben)->get(route('history'))->assertOk()->assertSee('Lunch tacos')->assertSee('$24.50');
    }

    public function test_lender_can_dispute_payment_and_return_iou_to_active_with_note(): void
    {
        Notification::fake();

        $alex = User::factory()->create();
        $ben = User::factory()->create();
        $this->makeFriends($alex, $ben);

        $iou = Iou::factory()->pendingConfirmation()->create([
            'borrower_id' => $alex->id,
            'lender_id' => $ben->id,
        ]);

        Livewire::actingAs($ben)
            ->test('pages::dashboard')
            ->call('openDisputeModal', $iou->id)
            ->set('disputeNote', 'Transfer has not arrived yet')
            ->call('disputePayment')
            ->assertHasNoErrors();

        $iou->refresh();
        $this->assertSame(IouStatus::Active, $iou->status);
        $this->assertSame('Transfer has not arrived yet', $iou->dispute_note);
        Notification::assertSentTo($alex, IouNotification::class, fn ($n) => $n->event === 'disputed' && $n->note === 'Transfer has not arrived yet');
    }

    public function test_dashboard_groups_mixed_currency_totals_and_formats_jpy_without_decimals(): void
    {
        $alex = User::factory()->create();
        $ben = User::factory()->create();
        $this->makeFriends($alex, $ben);

        Iou::factory()->create([
            'borrower_id' => $alex->id,
            'lender_id' => $ben->id,
            'amount_cents' => 2000,
            'currency' => 'USD',
            'status' => IouStatus::Active,
        ]);

        Iou::factory()->create([
            'borrower_id' => $alex->id,
            'lender_id' => $ben->id,
            'amount_cents' => 5000,
            'currency' => 'EUR',
            'status' => IouStatus::Active,
        ]);

        Iou::factory()->create([
            'borrower_id' => $ben->id,
            'lender_id' => $alex->id,
            'amount_cents' => 150000,
            'currency' => 'JPY',
            'status' => IouStatus::Active,
        ]);

        $this->actingAs($alex)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('$20.00 · €50.00')
            ->assertSee('¥1,500')
            ->assertDontSee('¥1,500.00');
    }

    public function test_unauthorized_users_cannot_transition_iou_states(): void
    {
        $borrower = User::factory()->create();
        $lender = User::factory()->create();
        $stranger = User::factory()->create();

        $pending = Iou::factory()->pendingApproval()->create([
            'borrower_id' => $borrower->id,
            'lender_id' => $lender->id,
        ]);

        // Borrower cannot approve their own IOU
        Livewire::actingAs($borrower)
            ->test('pages::dashboard')
            ->call('approveIou', $pending->id)
            ->assertNotFound();
        $this->assertSame(IouStatus::PendingApproval, $pending->fresh()->status);

        $active = Iou::factory()->create([
            'borrower_id' => $borrower->id,
            'lender_id' => $lender->id,
            'status' => IouStatus::Active,
        ]);

        // Lender and stranger cannot mark an active IOU as paid
        foreach ([$lender, $stranger] as $actor) {
            Livewire::actingAs($actor)
                ->test('pages::dashboard')
                ->call('markAsPaid', $active->id)
                ->assertNotFound();
            $this->assertSame(IouStatus::Active, $active->fresh()->status);
        }

        $pendingConfirm = Iou::factory()->pendingConfirmation()->create([
            'borrower_id' => $borrower->id,
            'lender_id' => $lender->id,
        ]);

        // Borrower cannot confirm receipt of their own payment
        Livewire::actingAs($borrower)
            ->test('pages::dashboard')
            ->call('confirmPayment', $pendingConfirm->id)
            ->assertNotFound();
        $this->assertSame(IouStatus::PendingConfirmation, $pendingConfirm->fresh()->status);
    }

    public function test_history_paginates_closed_ious(): void
    {
        $alex = User::factory()->create();
        $ben = User::factory()->create();

        Iou::factory()->closed()->count(30)->create([
            'borrower_id' => $alex->id,
            'lender_id' => $ben->id,
        ]);

        $component = Livewire::actingAs($alex)->test('pages::history');
        $paginator = $component->get('ious');

        $this->assertSame(30, $paginator->total());
        $this->assertSame(25, $paginator->count());
    }

    public function test_jpy_iou_requires_whole_yen_amount(): void
    {
        $alex = User::factory()->create();
        $ben = User::factory()->create();
        $this->makeFriends($alex, $ben);

        Livewire::actingAs($alex)
            ->test('pages::dashboard')
            ->set('lenderId', (string) $ben->id)
            ->set('currency', 'JPY')
            ->set('amount', '0.50')
            ->set('description', 'Ramen')
            ->set('dueDate', today()->addDays(3)->toDateString())
            ->call('createIou')
            ->assertHasErrors(['amount']);

        $this->assertDatabaseCount('ious', 0);
    }
}
