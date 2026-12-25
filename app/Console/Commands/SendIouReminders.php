<?php

namespace App\Console\Commands;

use App\Enums\IouStatus;
use App\Models\Iou;
use App\Notifications\IouNotification;
use Illuminate\Console\Command;

class SendIouReminders extends Command
{
    protected $signature = 'ious:send-reminders';

    protected $description = 'Send automated approaching, due-date, and overdue reminders for active IOUs';

    public function handle(): int
    {
        $today = today();

        $stages = [
            // 3.5.1: Approaching due date (3 days before) -> borrower
            [
                'operator' => '=',
                'date' => $today->copy()->addDays(3)->toDateString(),
                'column' => 'reminded_approaching_at',
                'event' => 'reminder_approaching',
                'notify_lender' => false,
            ],
            // 3.5.2: On the due date if not marked as paid -> borrower
            [
                'operator' => '=',
                'date' => $today->toDateString(),
                'column' => 'reminded_due_at',
                'event' => 'reminder_due',
                'notify_lender' => false,
            ],
            // 3.5.3: Past due date if still open -> both borrower and lender
            [
                'operator' => '<',
                'date' => $today->toDateString(),
                'column' => 'reminded_overdue_at',
                'event' => 'reminder_overdue',
                'notify_lender' => true,
            ],
        ];

        $sent = 0;

        foreach ($stages as $stage) {
            Iou::query()
                ->where('status', IouStatus::Active)
                ->whereDate('due_date', $stage['operator'], $stage['date'])
                ->whereNull($stage['column'])
                ->with(['borrower', 'lender'])
                ->eachById(function (Iou $iou) use ($stage, &$sent): void {
                    // Atomically claim the row before notifying so concurrent runs or retries cannot double-send
                    $claimed = Iou::query()
                        ->whereKey($iou->id)
                        ->where('status', IouStatus::Active)
                        ->whereNull($stage['column'])
                        ->update([$stage['column'] => now()]);

                    if ($claimed !== 1) {
                        return;
                    }

                    $iou->borrower->notify(new IouNotification($iou, $stage['event']));
                    $sent++;

                    if ($stage['notify_lender']) {
                        $iou->lender->notify(new IouNotification($iou, $stage['event']));
                        $sent++;
                    }
                });
        }

        $this->info("Sent {$sent} IOU reminder notification(s).");

        return self::SUCCESS;
    }
}
