<?php

namespace Tests\Feature;

use App\Enums\IouStatus;
use App\Models\Iou;
use App\Models\User;
use App\Notifications\IouNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class SendIouRemindersTest extends TestCase
{
    use RefreshDatabase;

    public function test_sends_approaching_due_and_overdue_reminders_once(): void
    {
        Notification::fake();

        $borrower = User::factory()->create();
        $lender = User::factory()->create();

        // 3 days before due -> borrower only
        $approaching = Iou::factory()->create([
            'borrower_id' => $borrower->id,
            'lender_id' => $lender->id,
            'due_date' => today()->addDays(3),
            'status' => IouStatus::Active,
        ]);

        // Due today -> borrower only
        $dueToday = Iou::factory()->create([
            'borrower_id' => $borrower->id,
            'lender_id' => $lender->id,
            'due_date' => today(),
            'status' => IouStatus::Active,
        ]);

        // 1 day overdue -> both borrower and lender
        $overdue = Iou::factory()->create([
            'borrower_id' => $borrower->id,
            'lender_id' => $lender->id,
            'due_date' => today()->subDay(),
            'status' => IouStatus::Active,
        ]);

        // Already pending confirmation -> no reminder
        Iou::factory()->pendingConfirmation()->create([
            'borrower_id' => $borrower->id,
            'lender_id' => $lender->id,
            'due_date' => today(),
        ]);

        $this->artisan('ious:send-reminders')->assertSuccessful();

        Notification::assertSentTo($borrower, IouNotification::class, fn ($n) => $n->iou->id === $approaching->id && $n->event === 'reminder_approaching');
        Notification::assertSentTo($borrower, IouNotification::class, fn ($n) => $n->iou->id === $dueToday->id && $n->event === 'reminder_due');
        Notification::assertSentTo($borrower, IouNotification::class, fn ($n) => $n->iou->id === $overdue->id && $n->event === 'reminder_overdue');
        Notification::assertSentTo($lender, IouNotification::class, fn ($n) => $n->iou->id === $overdue->id && $n->event === 'reminder_overdue');
        Notification::assertSentToTimes($lender, IouNotification::class, 1);

        // Running again on the same day should not double-send
        Notification::fake();
        $this->artisan('ious:send-reminders')->assertSuccessful();
        Notification::assertNothingSent();
    }

    public function test_sends_overdue_reminder_even_if_previous_days_run_was_missed(): void
    {
        Notification::fake();

        $borrower = User::factory()->create();
        $lender = User::factory()->create();

        $missedOverdue = Iou::factory()->create([
            'borrower_id' => $borrower->id,
            'lender_id' => $lender->id,
            'due_date' => today()->subDays(3),
            'status' => IouStatus::Active,
        ]);

        $this->artisan('ious:send-reminders')->assertSuccessful();

        Notification::assertSentTo($borrower, IouNotification::class, fn ($n) => $n->iou->id === $missedOverdue->id && $n->event === 'reminder_overdue');
        Notification::assertSentTo($lender, IouNotification::class, fn ($n) => $n->iou->id === $missedOverdue->id && $n->event === 'reminder_overdue');
    }
}
